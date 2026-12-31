<div>
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">{{ __('Productos') }}</h1>
        @can('products.create')
            <x-w-button label="Nuevo producto" icon="plus" primary :href="route('products.create')" wire:navigate />
        @endcan
    </div>

    <livewire:tables.product.product-table />

    <x-w-modal-card title="Stock por sucursal" wire:model="stockModal">
        @if ($stockProduct)
            <p class="mb-3 font-semibold">{{ $stockProduct->name }}</p>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left dark:border-zinc-700">
                            <th class="py-2">Sucursal</th>
                            <th class="py-2 text-right">Físico</th>
                            <th class="py-2 text-right">Apartado</th>
                            <th class="py-2 text-right">Disponible</th>
                            <th class="py-2 text-right">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($warehouses as $warehouse)
                            @php
                                $balance = $warehouse->stockBalances->first();
                                $physical = (float) $balance?->physical_quantity;
                                $reserved = (float) $balance?->reserved_quantity;
                                $available = round($physical - $reserved, 3);
                            @endphp
                            <tr class="border-b dark:border-zinc-700" wire:key="stock-{{ $warehouse->id }}">
                                <td class="py-2">{{ $warehouse->name }}</td>
                                <td class="py-2 text-right">{{ number_format($physical, 3) }}</td>
                                <td class="py-2 text-right">{{ number_format($reserved, 3) }}</td>
                                <td class="py-2 text-right font-semibold">{{ number_format($available, 3) }}</td>
                                <td class="py-2 text-right">
                                    <flux:badge size="sm" :color="$available > 0 ? 'green' : 'red'">
                                        {{ $available > 0 ? 'Con stock' : 'Sin stock' }}
                                    </flux:badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center">No hay sucursales activas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </x-w-modal-card>
</div>
