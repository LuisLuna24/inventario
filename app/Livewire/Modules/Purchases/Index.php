<?php

namespace App\Livewire\Modules\Purchases;

use App\Models\Purchase;
use App\Models\User;
use App\Services\Purchases\ReceivePurchase;
use DomainException;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class Index extends Component
{
    #[On('confirm-purchase')]
    public function confirmPurchase(int|string $rowId): void
    {
        abort_unless(auth()->user()?->can('purchases.confirm'), 403);
        $purchase = Purchase::query()->findOrFail($rowId);
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        try {
            app(ReceivePurchase::class)->handle($purchase, $user);
            $this->dispatch('pg:eventRefresh-purchaseTable');
            Flux::toast(
                heading: 'Compra confirmada',
                text: 'La entrada de inventario se registró correctamente.',
                variant: 'success',
            );
        } catch (Throwable $exception) {
            report($exception);
            Flux::toast(
                heading: 'No se pudo confirmar',
                text: $exception instanceof DomainException
                    ? $exception->getMessage()
                    : 'La compra no pudo aplicarse al inventario.',
                variant: 'warning',
            );
        }
    }

    public function render(): View
    {
        return view('livewire.modules.purchases.index');
    }
}
