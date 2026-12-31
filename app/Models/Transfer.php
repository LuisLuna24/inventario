<?php

namespace App\Models;

use App\States\Transfer\TransferState;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\ModelStates\HasStates;

/** @property TransferState $status */
#[Fillable(['origin_warehouse_id', 'destination_warehouse_id', 'created_by', 'serie', 'correlative', 'date', 'total', 'status', 'observation', 'is_request', 'rejection_reason'])]
class Transfer extends Model
{
    use HasStates;

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'total' => 'decimal:2',
            'status' => TransferState::class,
            'is_request' => 'boolean',
        ];
    }

    public function originWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'origin_warehouse_id');
    }

    public function destinationWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'destination_warehouse_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransferItem::class);
    }

    public function getFolioAttribute(): string
    {
        return 'TR-'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        $transfer = new self;

        return TransferState::all()
            ->map(function (string $class, string $name) use ($transfer): string {
                $state = TransferState::make($name, $transfer);

                return $state instanceof TransferState ? $state->label() : $name;
            })
            ->all();
    }
}
