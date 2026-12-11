<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'direction', 'name', 'movement_type', 'is_active', 'sort_order'])]
class InventoryAdjustmentType extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @return array<string, string> */
    public static function options(?string $direction = null): array
    {
        return static::query()->where('is_active', true)
            ->when($direction !== null, fn ($query) => $query->where('direction', $direction))
            ->orderBy('sort_order')->orderBy('name')->pluck('name', 'code')->all();
    }
}
