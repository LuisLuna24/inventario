<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ImportLegacyProducts extends Command
{
    protected $signature = 'inventory:import-products {path : Ruta del respaldo SQL} {--warehouse=1} {--created-by=1}';

    protected $description = 'Importa productos heredados y registra su inventario inicial';

    public function handle(): int
    {
        try {
            $path = (string) $this->argument('path');
            if (! is_file($path) || ! is_readable($path)) {
                throw new RuntimeException('El archivo SQL no existe o no se puede leer.');
            }

            $warehouseId = filter_var($this->option('warehouse'), FILTER_VALIDATE_INT);
            $userId = filter_var($this->option('created-by'), FILTER_VALIDATE_INT);
            if (! $warehouseId || ! $userId || ! Warehouse::find($warehouseId) || ! User::find($userId)) {
                throw new RuntimeException('El almacén o usuario indicado no existe.');
            }

            $rows = $this->parse(file_get_contents($path));
            DB::transaction(function () use ($rows, $warehouseId, $userId): void {
                $this->import($rows, $warehouseId, $userId);
            }, 3);
            $this->info('Importación verificada: '.count($rows).' productos; '.count(array_filter($rows, fn ($row) => $row['stock'] > 0)).' con stock inicial.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function parse(string $sql): array
    {
        $rows = [];
        $inside = false;
        foreach (preg_split('/\r\n|\n|\r/', $sql) as $line) {
            $line = trim($line);
            if (preg_match('/^INSERT INTO `products` \((.+)\) VALUES$/i', $line, $match)) {
                $columns = array_map(fn ($name) => trim($name, " `"), explode(',', $match[1]));
                $required = ['id', 'category_id', 'name', 'description', 'sku', 'barcode', 'price', 'cost', 'apply_iva', 'cost_package', 'units_package', 'stock', 'min_stock', 'porcent', 'created_at', 'updated_at', 'supplier_id'];
                if ($columns !== $required) {
                    throw new RuntimeException('Las columnas del respaldo no corresponden al formato esperado.');
                }
                $inside = true;
                continue;
            }
            if (! $inside) {
                continue;
            }
            if (! preg_match('/^\((.*)\)([,;])$/s', $line, $match)) {
                throw new RuntimeException('Fila SQL inválida cerca del producto '.(count($rows) + 1).'.');
            }
            $values = str_getcsv($match[1], ',', "'", '\\');
            if (count($values) !== count($columns)) {
                throw new RuntimeException('Número de columnas inválido cerca del producto '.(count($rows) + 1).'.');
            }
            $row = array_combine($columns, array_map(function ($value) {
                $value = trim($value);

                // str_getcsv conserva las barras de escape de MySQL.
                return $value === 'NULL' ? null : strtr($value, ['\\\\' => '\\', '\\n' => "\n", '\\r' => "\r", '\\"' => '"', "\\'" => "'"]);
            }, $values));
            $rows[] = $row;
            if ($match[2] === ';') {
                $inside = false;
            }
        }
        if ($inside || $rows === []) {
            throw new RuntimeException('El respaldo de productos está incompleto o vacío.');
        }

        return $rows;
    }

    private function import(array $rows, int $warehouseId, int $userId): void
    {
        $ids = $skus = $barcodes = [];
        $categories = Category::pluck('id')->flip();
        $suppliers = Supplier::pluck('id')->flip();
        foreach ($rows as $row) {
            $id = filter_var($row['id'], FILTER_VALIDATE_INT);
            $stock = filter_var($row['stock'], FILTER_VALIDATE_INT);
            if (! $id || $stock === false || $stock < 0 || isset($ids[$id])) {
                throw new RuntimeException('ID duplicado o stock inválido: '.$row['id']);
            }
            $ids[$id] = true;
            if (! $categories->has((int) $row['category_id']) || ($row['supplier_id'] !== null && ! $suppliers->has((int) $row['supplier_id']))) {
                throw new RuntimeException('Categoría o proveedor inexistente para producto '.$id);
            }
            if ($row['name'] === '' || mb_strlen($row['name']) > 255) {
                throw new RuntimeException('Nombre inválido para producto '.$id);
            }
            foreach (['sku', 'barcode'] as $field) {
                $value = $row[$field];
                if ($value !== null && $value !== '') {
                    $key = mb_strtolower($value);
                    $seen = $field === 'sku' ? $skus : $barcodes;
                    if (mb_strlen($value) > ($field === 'sku' ? 50 : 100) || isset($seen[$key])) {
                        throw new RuntimeException($field.' inválido o duplicado para producto '.$id);
                    }
                    if ($field === 'sku') {
                        $skus[$key] = true;
                    } else {
                        $barcodes[$key] = true;
                    }
                }
            }
        }

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $cost = (float) $row['cost'];
            $stock = (int) $row['stock'];
            $attributes = [
                'category_id' => (int) $row['category_id'], 'supplier_id' => $row['supplier_id'] === null ? null : (int) $row['supplier_id'],
                'name' => $row['name'], 'description' => $row['description'], 'sku' => $row['sku'] ?: null,
                'barcode' => $row['barcode'] ?: null, 'price' => $row['price'], 'cost' => $row['cost'],
                'apply_iva' => (bool) $row['apply_iva'], 'cost_iva' => round($cost * ((int) $row['apply_iva'] ? 1.16 : 1), 4),
                'cost_package' => $row['cost_package'], 'units_package' => $row['units_package'],
                'min_stock' => $row['min_stock'], 'porcent' => $row['porcent'],
                'is_layaway_allowed' => false, 'is_returnable' => true, 'is_active' => true,
            ];
            $existing = Product::query()->find($id);
            if ($existing) {
                if ($existing->name !== $row['name'] || $existing->sku !== $attributes['sku']) {
                    throw new RuntimeException('El producto '.$id.' ya existe con otros datos.');
                }
            } else {
                Product::query()->forceCreate(['id' => $id] + $attributes + ['created_at' => $row['created_at'], 'updated_at' => $row['updated_at']]);
            }

            if ($stock <= 0) {
                continue;
            }
            $detail = 'Importación inicial products.sql · ID '.$id;
            if (Inventory::query()->where('warehouse_id', $warehouseId)->where('product_id', $id)->where('movement_type', 'initial_import')->where('detail', $detail)->exists()) {
                continue;
            }
            if (StockBalance::query()->where('warehouse_id', $warehouseId)->where('product_id', $id)->exists() || Inventory::query()->where('warehouse_id', $warehouseId)->where('product_id', $id)->exists()) {
                throw new RuntimeException('El producto '.$id.' ya tiene inventario en el almacén indicado.');
            }
            StockBalance::create(['warehouse_id' => $warehouseId, 'product_id' => $id, 'physical_quantity' => $stock, 'reserved_quantity' => 0]);
            Inventory::create([
                'warehouse_id' => $warehouseId, 'product_id' => $id, 'movement_type' => 'initial_import', 'detail' => $detail,
                'quantity_in' => $stock, 'quantity_out' => 0, 'cost_in' => $cost, 'cost_out' => 0,
                'total_in' => round($stock * $cost, 2), 'total_out' => 0,
                'quantity_balance' => $stock, 'cost_balance' => $cost, 'total_balance' => round($stock * $cost, 2),
                'created_by' => $userId, 'occurred_at' => now(),
            ]);
        }
    }
}
