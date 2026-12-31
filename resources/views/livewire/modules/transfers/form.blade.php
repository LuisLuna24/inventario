@php
    $formatQty = fn ($value) => rtrim(rtrim(number_format((float) $value, 3), '0'), '.');
    $newRequest = $isRequest && ! $transferId;
@endphp

<div class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                {{ match (true) {
                    $responding => 'Responder solicitud',
                    $newRequest => 'Solicitar productos',
                    (bool) $transferId => 'Editar transferencia',
                    default => 'Nueva transferencia',
                } }}
            </h1>
            <p class="mt-0.5 text-sm text-slate-600 dark:text-zinc-400">{{ match (true) {
                $responding => 'Ajusta lo que vas a enviar y acepta, o rechaza con un motivo. No se mueve inventario.',
                $newRequest => 'Pide productos a otra sucursal. No se mueve inventario.',
                default => 'Guardar no mueve inventario. Enviar descuenta el stock del origen.',
            } }}</p>
        </div>
        <div><x-w-button label="Volver" icon="arrow-left" flat :href="route('transfers.index')" wire:navigate /></div>
    </div>

    <form wire:submit="save" x-on:product-selected.window="$wire.addProduct($event.detail.product.id)">
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 lg:items-start">
            @unless ($locked)
            <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-zinc-700 dark:bg-zinc-900 lg:col-span-7 xl:col-span-8">
                <div class="mb-4 flex flex-col gap-3 border-b border-slate-100 pb-4 dark:border-zinc-800">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Catálogo de productos</h2>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">Haz clic en una tarjeta para agregarla a la transferencia.</p>
                    </div>
                    <div class="w-full sm:max-w-sm">
                        <livewire:components.product-search module="transfers" cards wire:model.live="productSearch" wire:key="product-search" />
                    </div>
                </div>

                <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600 dark:text-zinc-400">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>Seleccionado</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>Stock bajo</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-600"></span>Sin stock</span>
                </div>

                <div id="product-search-cards" data-search-results data-term="{{ trim($productSearch) }}" class="transition-opacity" wire:loading.class="opacity-60" wire:target="productSearch,gotoPage,nextPage,previousPage">
                    @if ($catalog->isNotEmpty())
                        @php
                            $added = array_column($lines, 'quantity', 'product_id');
                        @endphp
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3">
                            @foreach ($catalog as $product)
                                @php
                                    $stock = $available[$product->id] ?? 0;
                                    $isSelected = array_key_exists($product->id, $added);
                                    $isOutOfStock = $stock <= 0;
                                    $isLowStock = ! $isOutOfStock && (float) $product->min_stock > 0 && $stock <= (float) $product->min_stock;
                                    $cardClasses = match (true) {
                                        $isSelected => 'border-emerald-600 bg-emerald-50/70 ring-1 ring-emerald-600/20 dark:border-emerald-500 dark:bg-emerald-950/30 dark:ring-emerald-500/20',
                                        $isOutOfStock => 'cursor-pointer border-rose-200 bg-rose-50/40 dark:border-rose-900/60 dark:bg-rose-950/20',
                                        $isLowStock => 'cursor-pointer border-amber-300 bg-amber-50/50 hover:border-amber-400 dark:border-amber-700/60 dark:bg-amber-950/20 dark:hover:border-amber-600',
                                        default => 'cursor-pointer border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/70 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-600 dark:hover:bg-zinc-800/70',
                                    };
                                @endphp
                                <button type="button" wire:key="transfer-catalog-product-{{ $product->id }}"
                                    data-id="{{ $product->id }}" @unless ($isSelected) x-on:click="$wire.productSearch ? $dispatch('product-pick', {{ $product->id }}) : $wire.addProduct({{ $product->id }})" @endunless aria-disabled="{{ $isSelected ? 'true' : 'false' }}"
                                    class="group flex min-h-[124px] flex-col justify-between rounded-xl border p-3.5 text-left transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 aria-[current]:outline-2 aria-[current]:outline-offset-2 aria-[current]:outline-emerald-600 {{ $cardClasses }}">
                                    <div class="w-full space-y-2">
                                        <div class="flex items-start justify-between gap-2">
                                            <span class="truncate rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-medium text-slate-600 dark:bg-zinc-800 dark:text-zinc-400">{{ $product->sku ?: ($product->barcode ?: '#'.$product->id) }}</span>
                                            @if ($isOutOfStock)
                                                <span class="inline-flex shrink-0 items-center gap-1 rounded-md bg-rose-100 px-1.5 py-0.5 text-xs font-semibold text-rose-800 dark:bg-rose-900/50 dark:text-rose-300"><x-w-icon name="exclamation-circle" class="h-3 w-3" />Sin stock</span>
                                            @elseif ($isLowStock)
                                                <span class="inline-flex shrink-0 items-center gap-1 rounded-md bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/50 dark:text-amber-300"><x-w-icon name="exclamation-triangle" class="h-3 w-3" />Bajo: {{ $formatQty($stock) }}</span>
                                            @else
                                                <span class="inline-flex shrink-0 items-center rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-medium tabular-nums text-slate-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $newRequest ? 'Tienes' : 'Disp.' }}: {{ $formatQty($stock) }}</span>
                                            @endif
                                        </div>
                                        <p class="line-clamp-2 text-sm font-semibold leading-snug text-slate-900 dark:text-zinc-100" title="{{ $product->name }}">{{ $product->name }}</p>
                                    </div>
                                    <div class="mt-3 flex w-full items-end justify-end pt-1">
                                        @if ($isSelected)
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2 py-1 text-xs font-semibold tabular-nums text-white"><x-w-icon name="check" class="h-3.5 w-3.5" />{{ is_numeric($added[$product->id]) ? $formatQty($added[$product->id]) : 'Agregado' }}</span>
                                        @else
                                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600 transition-colors group-hover:bg-slate-200 group-hover:text-slate-900 dark:bg-zinc-800 dark:text-zinc-300 dark:group-hover:bg-zinc-700 dark:group-hover:text-white"><x-w-icon name="plus" class="h-4 w-4" /></span>
                                        @endif
                                    </div>
                                </button>
                            @endforeach
                        </div>
                        @if ($catalog->hasPages())<div class="mt-4 border-t border-slate-100 pt-4 dark:border-zinc-800">{{ $catalog->links() }}</div>@endif
                    @elseif (trim($productSearch) !== '')
                        @include('livewire.components.product-search-empty')
                    @else
                        <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-6 py-14 text-center dark:border-zinc-700">
                            <x-w-icon name="magnifying-glass" class="mb-3 h-10 w-10 text-slate-300 dark:text-zinc-600" />
                            <p class="text-sm font-medium text-slate-700 dark:text-zinc-300">Aún no hay productos activos</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Los productos activos del catálogo aparecerán aquí.</p>
                        </div>
                    @endif
                </div>
            </section>
            @endunless

            <aside class="{{ $locked ? 'lg:col-span-12' : 'lg:sticky lg:top-4 lg:col-span-5 xl:col-span-4' }}">
                <div class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 lg:max-h-[calc(100vh-2rem)]">
                    <div class="flex shrink-0 items-center justify-between border-b border-slate-200 bg-slate-50/70 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800/60">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-600/10 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400"><x-w-icon name="arrows-right-left" class="h-4 w-4" /></span>
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Transferencia</h2>
                        </div>
                        <span class="rounded-md bg-slate-200/80 px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-700 dark:bg-zinc-700 dark:text-zinc-200" aria-live="polite">{{ count($lines) }} {{ count($lines) === 1 ? 'ítem' : 'ítems' }}</span>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto">
                        <div class="space-y-3 border-b border-slate-200 p-4 dark:border-zinc-700">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-1">
                                @if ($newRequest)
                                    <x-w-select label="Origen (quién surte)" wire:model="originId" placeholder="Elige un almacén"
                                        :options="$destinations" option-label="name" option-value="id" />
                                    <x-w-input label="Destino" :value="$origin?->name" readonly />
                                @else
                                    <x-w-input label="Origen" :value="$origin?->name" readonly />
                                    @if ($locked)
                                        <x-w-input label="Destino (solicitó)" :value="$destinations->firstWhere('id', $destinationId)?->name" readonly />
                                    @else
                                        <x-w-select label="Destino" wire:model="destinationId" placeholder="Elige un almacén"
                                            :options="$destinations" option-label="name" option-value="id" />
                                    @endif
                                @endif
                            </div>

                            @if ($locked)
                                @if ($observation !== '')
                                    <p class="whitespace-pre-line text-sm text-slate-600 dark:text-zinc-400"><span class="font-semibold">Notas:</span> {{ $observation }}</p>
                                @endif
                            @else
                            <div x-data="{ openDetails: {{ ($observation !== '' || $errors->has('observation')) ? 'true' : 'false' }} }" class="pt-0.5">
                                <button type="button" x-on:click="openDetails = ! openDetails" x-bind:aria-expanded="openDetails.toString()" aria-controls="transfer-additional-details" class="flex min-h-10 w-full cursor-pointer items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-zinc-700 dark:bg-zinc-800/60 dark:text-zinc-300 dark:hover:bg-zinc-800">
                                    <span>Detalles adicionales (notas)</span>
                                    <x-w-icon name="chevron-down" class="h-4 w-4 transition-transform duration-150" x-bind:class="openDetails ? 'rotate-180' : ''" />
                                </button>
                                <div id="transfer-additional-details" x-show="openDetails" x-cloak class="mt-3 rounded-lg border border-slate-200/80 bg-slate-50/50 p-3 dark:border-zinc-700/80 dark:bg-zinc-800/30">
                                    <x-w-textarea label="Notas" wire:model="observation" rows="2" maxlength="500" placeholder="Opcional" />
                                </div>
                            </div>
                            @endif
                        </div>

                        <div class="space-y-2.5 p-4">
                            @error('lines')<div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">{{ $message }}</div>@enderror

                            @forelse ($lines as $index => $line)
                                @php
                                    $product = $products->get($line['product_id']);
                                    $stock = $available[$line['product_id']] ?? 0;
                                @endphp
                                <div wire:key="line-{{ $line['product_id'] }}" class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-zinc-700/80 dark:bg-zinc-800/50">
                                    <div class="mb-2 flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold leading-snug text-slate-900 dark:text-zinc-100">{{ $product?->name }}</p>
                                            <p class="font-mono text-xs text-slate-500 dark:text-zinc-400">{{ $product?->sku ?: ($product?->barcode ?: '#'.$line['product_id']) }}</p>
                                            @if ($locked)<p class="text-xs font-medium text-slate-600 dark:text-zinc-400">Solicitado: {{ $formatQty($requested[$line['product_id']] ?? 0) }}</p>@endif
                                        </div>
                                        @unless ($locked)
                                            <x-w-mini-button flat negative sm icon="trash" class="shrink-0"
                                                wire:click="removeLine({{ $index }})" aria-label="Quitar {{ $product?->name }}" />
                                        @endunless
                                    </div>
                                    @error("lines.{$index}.product_id")
                                        <p class="mb-2 text-xs text-rose-600 dark:text-rose-400" role="alert">{{ $message }}</p>
                                    @enderror
                                    <div class="grid grid-cols-12 items-start gap-2">
                                        <div class="col-span-7">
                                            <x-w-input type="number" :label="$locked ? 'A enviar' : 'Cantidad'" min="0" step="0.001" inputmode="decimal"
                                                wire:model.live.blur="lines.{{ $index }}.quantity" />
                                        </div>
                                        <div class="col-span-5 text-right">
                                            <span class="block text-xs font-medium text-slate-600 dark:text-zinc-400">{{ $newRequest ? 'Tienes' : 'Disponible' }}</span>
                                            <span class="mt-3 block text-sm font-semibold tabular-nums text-slate-800 dark:text-zinc-200">{{ $formatQty($stock) }}</span>
                                        </div>
                                    </div>
                                    @if (! $newRequest && is_numeric($line['quantity']) && (float) $line['quantity'] > $stock && ! $errors->has("lines.{$index}.quantity"))
                                        <p class="mt-2 text-xs font-semibold text-amber-800 dark:text-amber-300">Supera el disponible: se puede guardar, no enviar.</p>
                                    @endif
                                </div>
                            @empty
                                <div class="flex flex-col items-center justify-center py-8 text-center">
                                    <div class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-zinc-800 dark:text-zinc-500"><x-w-icon name="inbox" class="h-5 w-5" /></div>
                                    <p class="text-sm font-medium text-slate-700 dark:text-zinc-300">Aún no agregas productos</p>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Selecciónalos en el catálogo para armar la transferencia.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="shrink-0 border-t border-slate-200 bg-slate-50/95 p-4 dark:border-zinc-700 dark:bg-zinc-800/95">
                        <div class="flex flex-col gap-2">
                            @if ($responding)
                                <x-w-button label="Aceptar" icon="check" positive class="w-full" spinner="accept" wire:click="accept" wire:loading.attr="disabled" />
                                <x-w-textarea label="Motivo del rechazo" wire:model="rejectionReason" rows="2" maxlength="500" />
                                <x-w-button label="Rechazar" icon="x-mark" negative outline class="w-full" spinner="reject" wire:click="reject" wire:loading.attr="disabled"
                                    wire:confirm="¿Rechazar la solicitud? No se puede deshacer." />
                            @elseif ($newRequest)
                                <x-w-button type="submit" label="Solicitar" icon="paper-airplane" positive class="w-full" spinner="save" wire:loading.attr="disabled" />
                            @elseif (auth()->user()->can('transfers.send'))
                                <x-w-button label="Enviar" icon="paper-airplane" positive class="w-full" spinner="send" wire:click="send" wire:loading.attr="disabled"
                                    wire:confirm="¿Enviar la transferencia? Se descontará el stock del origen y ya no podrás editarla." />
                                <x-w-button type="submit" label="Guardar" icon="bookmark" secondary class="w-full" spinner="save" wire:loading.attr="disabled" />
                            @else
                                <x-w-button type="submit" label="Guardar" icon="bookmark" positive class="w-full" spinner="save" wire:loading.attr="disabled" />
                            @endif
                            <x-w-button label="Cancelar" flat class="w-full" :href="route('transfers.index')" wire:navigate />
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </form>
</div>
