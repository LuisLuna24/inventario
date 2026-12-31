<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @property float|string|null $physical_stock Suma por almacén (withSum).
 * @property float|string|null $reserved_stock Suma por almacén (withSum).
 */
#[Fillable(['category_id', 'supplier_id', 'name', 'description', 'sku', 'barcode', 'price', 'cost', 'apply_iva', 'cost_iva', 'cost_package', 'units_package', 'min_stock', 'porcent', 'is_layaway_allowed', 'is_returnable', 'is_active'])]
class Product extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost' => 'decimal:4',
            'apply_iva' => 'boolean',
            'cost_iva' => 'decimal:4',
            'cost_package' => 'decimal:4',
            'units_package' => 'decimal:3',
            'min_stock' => 'decimal:3',
            'is_layaway_allowed' => 'boolean',
            'is_returnable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return HasMany<StockBalance, $this> */
    public function stockBalances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function inventoryAdjustmentItems(): HasMany
    {
        return $this->hasMany(InventoryAdjustmentItem::class);
    }

    public function productTags(): HasMany
    {
        return $this->hasMany(ProductTag::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'product_tags')->withTimestamps();
    }

    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable');
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if ($product->isDirty(['name', 'sku'])) {
                $product->search_text = self::buildSearchText((string) $product->name, $product->sku);
            }
        });
    }

    /** Sin acentos y con letras y números separados: "150sz", "150 SZ" y "DM-150" coinciden. */
    public static function normalizeForSearch(string $text): string
    {
        $text = preg_replace('/(?<=\d)(?=[a-z])|(?<=[a-z])(?=\d)/', ' ', mb_strtolower(Str::ascii($text)));

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', (string) $text));
    }

    /**
     * Contenido del índice FULLTEXT. El prefijo "xq" hace que "dm", "z" o "de" superen el mínimo de
     * 3 letras y no sean palabras vacías, sin tocar la configuración del servidor.
     */
    public static function buildSearchText(string $name, ?string $sku): string
    {
        $words = array_filter(explode(' ', self::normalizeForSearch($name.' '.$sku)), fn (string $word): bool => $word !== '');

        return implode(' ', array_map(fn (string $word): string => 'xq'.$word, $words));
    }

    /** Para cargas que no disparan eventos (seeders, DB::table, upsert). No cambia updated_at. */
    public static function rebuildSearchText(): int
    {
        $total = 0;

        DB::table('products')->select(['id', 'name', 'sku'])->chunkById(1000, function ($products) use (&$total): void {
            DB::transaction(function () use ($products): void {
                foreach ($products as $product) {
                    DB::table('products')->where('id', $product->id)->update(['search_text' => self::buildSearchText($product->name, $product->sku)]);
                }
            });
            $total += $products->count();
        });

        return $total;
    }
}
