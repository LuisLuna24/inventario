<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $categories = Category::pluck('id', 'name');
        $suppliers = Supplier::pluck('id', 'name');

        $products = [
            ['category' => 'Papelería', 'supplier' => 'Distribuidora La Central', 'name' => 'Cuaderno profesional cuadro grande', 'cost' => 38.00, 'price' => 49.40],
            ['category' => 'Papelería', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Cuaderno profesional raya', 'cost' => 38.00, 'price' => 49.40],
            ['category' => 'Papelería', 'supplier' => 'Distribuidora La Central', 'name' => 'Paquete de hojas blancas carta', 'cost' => 82.00, 'price' => 106.60],
            ['category' => 'Papelería', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Bolígrafo tinta azul', 'cost' => 6.50, 'price' => 8.45],
            ['category' => 'Papelería', 'supplier' => 'Distribuidora La Central', 'name' => 'Bolígrafo tinta negra', 'cost' => 6.50, 'price' => 8.45],
            ['category' => 'Papelería', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Lápiz de grafito número 2', 'cost' => 4.00, 'price' => 5.20],
            ['category' => 'Papelería', 'supplier' => 'Distribuidora La Central', 'name' => 'Borrador blanco', 'cost' => 3.50, 'price' => 4.55],
            ['category' => 'Papelería', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Sacapuntas metálico', 'cost' => 9.00, 'price' => 11.70],
            ['category' => 'Papelería', 'supplier' => 'Distribuidora La Central', 'name' => 'Marcador permanente negro', 'cost' => 14.00, 'price' => 18.20],
            ['category' => 'Papelería', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Cinta adhesiva transparente', 'cost' => 12.00, 'price' => 15.60],
            ['category' => 'Limpieza', 'supplier' => 'Distribuidora La Central', 'name' => 'Detergente en polvo 1 kg', 'cost' => 32.00, 'price' => 38.40],
            ['category' => 'Limpieza', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Cloro multiusos 1 L', 'cost' => 15.00, 'price' => 18.00],
            ['category' => 'Limpieza', 'supplier' => 'Distribuidora La Central', 'name' => 'Limpiador de pisos 1 L', 'cost' => 24.00, 'price' => 28.80],
            ['category' => 'Limpieza', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Jabón líquido para manos', 'cost' => 28.00, 'price' => 33.60],
            ['category' => 'Limpieza', 'supplier' => 'Distribuidora La Central', 'name' => 'Esponja para trastes', 'cost' => 8.00, 'price' => 9.60],
            ['category' => 'Limpieza', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Fibra verde para cocina', 'cost' => 7.00, 'price' => 8.40],
            ['category' => 'Limpieza', 'supplier' => 'Distribuidora La Central', 'name' => 'Bolsa para basura grande', 'cost' => 45.00, 'price' => 54.00],
            ['category' => 'Limpieza', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Guantes de látex medianos', 'cost' => 22.00, 'price' => 26.40],
            ['category' => 'Limpieza', 'supplier' => 'Distribuidora La Central', 'name' => 'Papel higiénico paquete de 4', 'cost' => 36.00, 'price' => 43.20],
            ['category' => 'Limpieza', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Toallas de papel', 'cost' => 30.00, 'price' => 36.00],
            ['category' => 'Abarrotes', 'supplier' => 'Distribuidora La Central', 'name' => 'Arroz blanco 1 kg', 'cost' => 24.00, 'price' => 27.60],
            ['category' => 'Abarrotes', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Frijol negro 1 kg', 'cost' => 30.00, 'price' => 34.50],
            ['category' => 'Abarrotes', 'supplier' => 'Distribuidora La Central', 'name' => 'Azúcar estándar 1 kg', 'cost' => 22.00, 'price' => 25.30],
            ['category' => 'Abarrotes', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Aceite vegetal 1 L', 'cost' => 35.00, 'price' => 40.25],
            ['category' => 'Abarrotes', 'supplier' => 'Distribuidora La Central', 'name' => 'Sal de mesa 1 kg', 'cost' => 12.00, 'price' => 13.80],
            ['category' => 'Abarrotes', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Café soluble 100 g', 'cost' => 48.00, 'price' => 55.20],
            ['category' => 'Abarrotes', 'supplier' => 'Distribuidora La Central', 'name' => 'Galletas de vainilla', 'cost' => 18.00, 'price' => 20.70],
            ['category' => 'Abarrotes', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Atún en lata 140 g', 'cost' => 21.00, 'price' => 24.15],
            ['category' => 'Abarrotes', 'supplier' => 'Distribuidora La Central', 'name' => 'Leche entera 1 L', 'cost' => 24.00, 'price' => 27.60],
            ['category' => 'Abarrotes', 'supplier' => 'Comercializadora Luna Norte', 'name' => 'Agua purificada 1.5 L', 'cost' => 13.00, 'price' => 14.95],
        ];

        foreach ($products as $index => $product) {
            $cost = $product['cost'];

            Product::create([
                'category_id' => $categories[$product['category']],
                'supplier_id' => $suppliers[$product['supplier']],
                'name' => $product['name'],
                'description' => 'Producto de demostración para el catálogo de inventario.',
                'sku' => 'SKU-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'barcode' => '750000000'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'price' => $product['price'],
                'cost' => $cost,
                'apply_iva' => true,
                'cost_iva' => round($cost * 1.16, 4),
                'min_stock' => 5,
                'porcent' => 20,
                'is_layaway_allowed' => false,
                'is_returnable' => true,
                'is_active' => true,
            ]);
        }
    }
}
