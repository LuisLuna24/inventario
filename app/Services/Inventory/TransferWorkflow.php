<?php

namespace App\Services\Inventory;

use App\Models\Inventory;
use App\Models\StockBalance;
use App\Models\Transfer;
use App\Models\TransferItem;
use App\Models\User;
use App\States\Transfer\Received;
use App\States\Transfer\Rejected;
use App\States\Transfer\Saved;
use App\States\Transfer\Sent;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cambios de estatus de una transferencia. Cada uno bloquea la fila y vuelve a revisar
 * permiso, almacén y estatus dentro de la transacción, así no puede aplicarse dos veces.
 */
class TransferWorkflow
{
    /** El origen ve todo lo suyo; el destino, sus solicitudes y lo que ya le enviaron. */
    public static function visibleTo(User $user): Builder
    {
        $warehouseId = $user->warehouse_id ?? 0;

        return Transfer::query()->where(fn (Builder $query) => $query
            ->where('origin_warehouse_id', $warehouseId)
            ->orWhere(fn (Builder $incoming) => $incoming
                ->where('destination_warehouse_id', $warehouseId)
                ->where(fn (Builder $visible) => $visible
                    ->where('is_request', true)
                    ->orWhere('status', '!=', Saved::$name))));
    }

    public function send(int $transferId, User $user): void
    {
        abort_unless($user->can('transfers.send'), 403);

        DB::transaction(function () use ($transferId, $user): void {
            $transfer = $this->lockDraft($transferId, $user);
            $transfer->load(['items.product', 'destinationWarehouse']);

            if ((int) $transfer->destination_warehouse_id === (int) $transfer->origin_warehouse_id) {
                throw new DomainException('El origen y el destino deben ser distintos.');
            }
            if (! $transfer->destinationWarehouse->is_active) {
                throw new DomainException('El almacén de destino está inactivo.');
            }
            if ($transfer->items->isEmpty()) {
                throw new DomainException('La transferencia debe tener al menos un producto.');
            }

            $balances = StockBalance::query()
                ->where('warehouse_id', $transfer->origin_warehouse_id)
                ->whereIn('product_id', $transfer->items->pluck('product_id'))
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            $total = 0.0;

            foreach ($transfer->items->sortBy('id')->values() as $index => $item) {
                $quantity = round((float) $item->quantity, 3);

                // En una solicitud, 0 significa que el origen no surte ese producto.
                if ($transfer->is_request && $quantity === 0.0) {
                    continue;
                }

                $balance = $balances->get($item->product_id);
                $available = $balance ? round((float) $balance->physical_quantity - (float) $balance->reserved_quantity, 3) : 0.0;

                if ($quantity <= 0 || $quantity > $available) {
                    throw ValidationException::withMessages(["lines.{$index}.quantity" => $quantity <= 0
                        ? "{$item->product->name}: la cantidad debe ser mayor que 0."
                        : "{$item->product->name}: solo hay ".number_format(max($available, 0), 3).' disponibles.']);
                }

                $item->update(['unit_cost' => $item->product->cost]);
                $total += $quantity * (float) $item->unit_cost;

                $balance->update(['physical_quantity' => round((float) $balance->physical_quantity - $quantity, 3)]);
                $this->recordMovement($transfer, $item, $balance, $user, 'transfer_out');
            }

            $transfer->fill(['date' => now(), 'total' => round($total, 2)]);
            $transfer->status->transitionTo(Sent::class, $user);
        }, 3);
    }

    public function receive(int $transferId, User $user): void
    {
        abort_unless($user->can('transfers.receive'), 403);

        DB::transaction(function () use ($transferId, $user): void {
            $transfer = $this->lockFor($transferId, $user, Received::class, 'Solo el almacén de destino puede recibir una transferencia enviada.');

            foreach ($transfer->items()->where('quantity', '>', 0)->orderBy('product_id')->get() as $item) {
                $key = ['warehouse_id' => $transfer->destination_warehouse_id, 'product_id' => $item->product_id];

                StockBalance::query()->upsert(
                    [$key + ['physical_quantity' => 0, 'reserved_quantity' => 0, 'updated_at' => now()]],
                    ['warehouse_id', 'product_id'],
                    [],
                );
                $balance = StockBalance::query()->where($key)->lockForUpdate()->firstOrFail();

                $balance->update(['physical_quantity' => round((float) $balance->physical_quantity + (float) $item->quantity, 3)]);
                $this->recordMovement($transfer, $item, $balance, $user, 'transfer_in');
            }

            $transfer->status->transitionTo(Received::class, $user);
        }, 3);
    }

    public function delete(int $transferId, User $user): void
    {
        abort_unless($user->can('transfers.delete'), 403);

        DB::transaction(function () use ($transferId, $user): void {
            $transfer = $this->lockDraft($transferId, $user);

            if ($transfer->is_request) {
                throw new DomainException('Una solicitud aceptada no se puede eliminar.');
            }

            $transfer->items()->delete();
            $transfer->delete();
        }, 3);
    }

    /** @param array<int, int|float|string> $quantities cantidad a enviar por product_id */
    public function accept(int $transferId, User $user, array $quantities): void
    {
        abort_unless($user->can('transfers.update'), 403);

        DB::transaction(function () use ($transferId, $user, $quantities): void {
            $transfer = $this->lockFor($transferId, $user, Saved::class, 'Solo el origen puede aceptar una solicitud pendiente.');
            $this->setQuantities($transfer, $quantities);
            $transfer->status->transitionTo(Saved::class, $user);
        }, 3);
    }

    public function reject(int $transferId, User $user, string $reason): void
    {
        abort_unless($user->can('transfers.update'), 403);

        DB::transaction(function () use ($transferId, $user, $reason): void {
            $transfer = $this->lockFor($transferId, $user, Rejected::class, 'Solo el origen puede rechazar una solicitud pendiente.');
            $transfer->status->transitionTo(Rejected::class, $user, $reason);
        }, 3);
    }

    /**
     * Ajusta lo que se enviará en una solicitud; lo solicitado no cambia ni se agregan productos.
     * Debe llamarse dentro de una transacción, con la transferencia bloqueada.
     *
     * @param  array<int, int|float|string>  $quantities
     */
    public function setQuantities(Transfer $transfer, array $quantities): void
    {
        $total = 0.0;
        $supplied = false;

        foreach ($transfer->items()->with('product')->get() as $item) {
            $quantity = round((float) ($quantities[$item->product_id] ?? $item->quantity), 3);

            if ($quantity < 0) {
                throw new DomainException('Las cantidades no pueden ser negativas.');
            }

            $item->update(['quantity' => $quantity, 'unit_cost' => $item->product->cost]);
            $total += $quantity * (float) $item->unit_cost;
            $supplied = $supplied || $quantity > 0;
        }

        if (! $supplied) {
            throw new DomainException('Envía al menos un producto con cantidad mayor que 0, o rechaza la solicitud.');
        }

        $transfer->update(['total' => round($total, 2)]);
    }

    /** Borrador del almacén del usuario, bloqueado hasta que termine la transacción. */
    public function lockDraft(int $transferId, User $user): Transfer
    {
        $transfer = Transfer::query()->lockForUpdate()->find($transferId);

        if ($transfer === null) {
            throw new DomainException('La transferencia ya no existe.');
        }
        if ((int) $transfer->origin_warehouse_id !== (int) $user->warehouse_id) {
            throw new DomainException('Solo el almacén de origen puede modificar la transferencia.');
        }
        if (! $transfer->status->equals(Saved::class)) {
            throw new DomainException('La transferencia ya no está en Guardado.');
        }

        return $transfer;
    }

    /** Transferencia bloqueada, solo si este usuario puede pasarla al estado indicado. */
    private function lockFor(int $transferId, User $user, string $state, string $message): Transfer
    {
        $transfer = Transfer::query()->lockForUpdate()->find($transferId);

        if (! $transfer?->status->canTransitionTo($state, $user)) {
            throw new DomainException($message);
        }

        return $transfer;
    }

    private function recordMovement(Transfer $transfer, TransferItem $item, StockBalance $balance, User $user, string $type): void
    {
        $quantity = round((float) $item->quantity, 3);
        $cost = round((float) $item->unit_cost, 4);
        $in = $type === 'transfer_in';

        Inventory::create([
            'warehouse_id' => $balance->warehouse_id,
            'product_id' => $item->product_id,
            'transfer_item_id' => $item->id,
            'movement_type' => $type,
            'detail' => $transfer->folio,
            'quantity_in' => $in ? $quantity : 0,
            'quantity_out' => $in ? 0 : $quantity,
            'cost_in' => $in ? $cost : 0,
            'cost_out' => $in ? 0 : $cost,
            'total_in' => $in ? round($quantity * $cost, 2) : 0,
            'total_out' => $in ? 0 : round($quantity * $cost, 2),
            'quantity_balance' => $balance->physical_quantity,
            'cost_balance' => $cost,
            'total_balance' => round((float) $balance->physical_quantity * $cost, 2),
            'created_by' => $user->id,
            'occurred_at' => now(),
        ]);
    }
}
