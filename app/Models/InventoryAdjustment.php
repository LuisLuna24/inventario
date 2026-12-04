<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['warehouse_id', 'adjustment_type', 'reason', 'status', 'created_by', 'authorized_by', 'authorized_at', 'completed_at'])]
class InventoryAdjustment extends Model
{
    public const TYPE_INCREASE = 'increase';

    public const TYPE_DECREASE = 'decrease';

    public const TYPE_COUNT = 'count';

    public const STATUS_PENDING = 'pending';

    public const STATUS_AUTHORIZED = 'authorized';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'authorized_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Warehouse, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function authorizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    /** @return HasMany<InventoryAdjustmentItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InventoryAdjustmentItem::class);
    }

    public function getFolioAttribute(): string
    {
        return 'AJ-'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_AUTHORIZED], true);
    }

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_INCREASE => 'Entrada por corrección',
            self::TYPE_DECREASE => 'Salida por merma o pérdida',
            self::TYPE_COUNT => 'Conteo físico',
        ];
    }

    /** @return array<string, string> */
    public static function directionOptions(): array
    {
        return ['entry' => 'Entrada', 'exit' => 'Salida', 'count' => 'Conteo físico'];
    }

    /** @return array<string, string> */
    public static function typeOptionsForDirection(string $direction): array
    {
        return match ($direction) {
            'entry' => [self::TYPE_INCREASE => self::typeOptions()[self::TYPE_INCREASE]],
            'exit' => [self::TYPE_DECREASE => self::typeOptions()[self::TYPE_DECREASE]],
            'count' => [self::TYPE_COUNT => self::typeOptions()[self::TYPE_COUNT]],
            default => [],
        };
    }

    public function typeLabel(): string
    {
        return self::typeOptions()[$this->adjustment_type] ?? $this->adjustment_type;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_AUTHORIZED => 'Autorizado',
            self::STATUS_COMPLETED => 'Completado',
            self::STATUS_CANCELLED => 'Cancelado',
            default => 'Pendiente',
        };
    }
}
