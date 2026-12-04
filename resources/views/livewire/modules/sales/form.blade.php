<div class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">Nueva venta</h1>
                <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold {{ $hasOpenSession ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300' : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300' }}">
                    {{ $hasOpenSession ? 'Caja abierta' : 'Sin caja abierta' }}
                </span>
            </div>
            <p class="mt-0.5 text-sm text-slate-600 dark:text-zinc-400">{{ now()->format('d/m/Y H:i') }} · El precio del catálogo ya incluye el IVA indicado.</p>
        </div>
        <x-w-button label="Volver" icon="arrow-left" flat :href="route('sales.index')" wire:navigate />
    </div>

    @unless ($hasOpenSession)
        <div role="alert" class="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
            <div class="flex-1">
                <p class="font-semibold">No hay una sesión de caja abierta</p>
                <p class="mt-0.5 text-sm">Puedes registrar pagos con tarjeta o transferencia. Abre una caja si recibirás efectivo.</p>
                <a href="{{ route('cash-registers.index') }}" wire:navigate class="mt-2 inline-flex min-h-10 items-center rounded-lg border border-amber-400 px-3 py-2 text-sm font-semibold text-amber-950 transition-colors hover:bg-amber-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 dark:border-amber-700 dark:text-amber-200 dark:hover:bg-amber-950/70">
                    Ir a cajas
                </a>
            </div>
        </div>
    @endunless

    @if($cashSessions->isNotEmpty())
        <label class="block text-sm font-medium">Turno para pagos en efectivo
            <select wire:model="cashSessionId" class="mt-1 w-full rounded border p-2 sm:max-w-sm">
                <option value="">Selecciona un turno</option>
                @foreach($cashSessions as $session)
                    <option value="{{ $session->id }}">{{ $session->cashRegister?->name }} · Turno #{{ $session->id }}</option>
                @endforeach
            </select>
        </label>
        @error('cashSessionId') <p role="alert" class="text-sm text-rose-600">{{ $message }}</p> @enderror
    @endif

    <form wire:submit="submit">
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 lg:items-start">
            <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-zinc-700 dark:bg-zinc-900 lg:col-span-7 xl:col-span-8">
                <div class="mb-4 flex flex-col gap-3 border-b border-slate-100 pb-4 dark:border-zinc-800 xl:flex-row xl:items-center xl:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Catálogo de productos</h2>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">Haz clic en una tarjeta para agregar; los productos agotados no se pueden vender.</p>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <div class="sm:w-44">
                            <label for="sale-catalog-category" class="sr-only">Categoría</label>
                            <select id="sale-catalog-category" wire:model.live="categoryId" class="w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 transition-colors focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:focus:border-zinc-500">
                                <option value="">Todas las categorías</option>
                                @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="relative flex-1 sm:w-64">
                            <label for="sale-catalog-search" class="sr-only">Buscar producto</label>
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 dark:text-zinc-500"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg></span>
                            <input id="sale-catalog-search" type="search" wire:model.live.debounce.300ms="productSearch" placeholder="Buscar por nombre, SKU o código..." class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-9 text-sm text-slate-900 placeholder-slate-400 transition-colors focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:placeholder-zinc-500 dark:focus:border-zinc-500" />
                            @if ($productSearch !== '')
                                <button type="button" wire:click="$set('productSearch', '')" aria-label="Limpiar búsqueda" class="absolute inset-y-0 right-0 flex min-h-11 min-w-11 cursor-pointer items-center justify-center text-slate-400 transition-colors hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-emerald-600 dark:text-zinc-500 dark:hover:text-zinc-300"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg></button>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600 dark:text-zinc-400">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>Seleccionado</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>Stock bajo</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-600"></span>Sin stock</span>
                </div>

                @if ($products->isNotEmpty())
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                        @foreach ($products as $product)
                            @php
                                $cartLine = collect($lines)->firstWhere('product_id', $product->id);
                                $inCart = $cartLine !== null;
                                $cartQty = $inCart ? (float) ($cartLine['quantity'] ?? 0) : 0;
                                $cartQtyLabel = rtrim(rtrim(number_format($cartQty, 3, '.', ''), '0'), '.');
                                $available = max((float) $product->physical_stock - (float) $product->reserved_stock, 0);
                                $availableLabel = rtrim(rtrim(number_format($available, 3, '.', ''), '0'), '.');
                                $isOutOfStock = $available <= 0;
                                $isLowStock = ! $isOutOfStock && (float) $product->min_stock > 0 && $available <= (float) $product->min_stock;
                                $cardClasses = match (true) {
                                    $inCart => 'border-emerald-600 bg-emerald-50/70 ring-1 ring-emerald-600/20 dark:border-emerald-500 dark:bg-emerald-950/30 dark:ring-emerald-500/20',
                                    $isOutOfStock => 'border-rose-200 bg-rose-50/40 dark:border-rose-900/60 dark:bg-rose-950/20',
                                    $isLowStock => 'border-amber-300 bg-amber-50/50 hover:border-amber-400 dark:border-amber-700/60 dark:bg-amber-950/20 dark:hover:border-amber-600',
                                    default => 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/70 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-600 dark:hover:bg-zinc-800/70',
                                };
                            @endphp
                            <button type="button" wire:key="sale-catalog-product-{{ $product->id }}" wire:click="selectProduct({{ $product->id }})" @disabled($isOutOfStock) class="group flex min-h-[124px] flex-col justify-between rounded-xl border p-3.5 text-left transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:cursor-not-allowed disabled:opacity-70 {{ $isOutOfStock ? '' : 'cursor-pointer' }} {{ $cardClasses }}">
                                <div class="w-full space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="truncate rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-medium text-slate-600 dark:bg-zinc-800 dark:text-zinc-400">{{ $product->sku ?: ($product->barcode ?: '#'.$product->id) }}</span>
                                        @if ($isOutOfStock)
                                            <span class="inline-flex shrink-0 items-center gap-1 rounded-md bg-rose-100 px-1.5 py-0.5 text-xs font-semibold text-rose-800 dark:bg-rose-900/50 dark:text-rose-300"><svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>Sin stock</span>
                                        @elseif ($isLowStock)
                                            <span class="inline-flex shrink-0 items-center gap-1 rounded-md bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/50 dark:text-amber-300"><svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126Z" /></svg>Bajo: {{ $availableLabel }}</span>
                                        @else
                                            <span class="inline-flex shrink-0 items-center rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-medium tabular-nums text-slate-700 dark:bg-zinc-800 dark:text-zinc-300">Disp.: {{ $availableLabel }}</span>
                                        @endif
                                    </div>
                                    <p class="line-clamp-2 text-sm font-semibold leading-snug text-slate-900 dark:text-zinc-100" title="{{ $product->name }}">{{ $product->name }}</p>
                                </div>
                                <div class="mt-3 flex w-full items-end justify-between gap-2 pt-1">
                                    <div><span class="block text-xs font-medium text-slate-600 dark:text-zinc-400">Precio</span><span class="text-sm font-semibold tabular-nums text-slate-800 dark:text-zinc-200">${{ number_format((float) $product->price, 2) }}</span>@if ($product->apply_iva)<span class="block text-xs text-slate-600 dark:text-zinc-400">IVA incluido</span>@endif</div>
                                    @if ($inCart)
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2 py-1 text-xs font-semibold tabular-nums text-white"><svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>{{ $cartQtyLabel }}</span>
                                    @elseif (! $isOutOfStock)
                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600 transition-colors group-hover:bg-slate-200 group-hover:text-slate-900 dark:bg-zinc-800 dark:text-zinc-300 dark:group-hover:bg-zinc-700 dark:group-hover:text-white"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg></span>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>
                    @if ($products->hasPages())<div class="mt-4 border-t border-slate-100 pt-4 dark:border-zinc-800">{{ $products->links() }}</div>@endif
                @else
                    <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-6 py-14 text-center dark:border-zinc-700">
                        <svg class="mb-3 h-10 w-10 text-slate-300 dark:text-zinc-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                        <p class="text-sm font-medium text-slate-700 dark:text-zinc-300">No se encontraron productos</p><p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Intenta con otro término de búsqueda o cambia la categoría.</p>
                        @if ($productSearch !== '' || $categoryId)<button type="button" wire:click="$set('productSearch', ''); $set('categoryId', null)" class="mt-3 min-h-11 cursor-pointer rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800">Limpiar filtros</button>@endif
                    </div>
                @endif
            </section>

            <aside class="lg:sticky lg:top-4 lg:col-span-5 xl:col-span-4">
                <div class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 lg:max-h-[calc(100vh-2rem)]">
                    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50/70 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800/60">
                        <div class="flex items-center gap-2"><span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-600/10 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M3.75 4.5h16.5A1.5 1.5 0 0 1 21.75 6v12a1.5 1.5 0 0 1-1.5 1.5H3.75A1.5 1.5 0 0 1 2.25 18V6a1.5 1.5 0 0 1 1.5-1.5Zm3 10.5h2.25" /></svg></span><h2 class="text-sm font-semibold text-slate-900 dark:text-white">Ticket de venta</h2></div>
                        <span class="rounded-md bg-slate-200/80 px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-700 dark:bg-zinc-700 dark:text-zinc-200" aria-live="polite">{{ count($lines) }} {{ count($lines) === 1 ? 'ítem' : 'ítems' }}</span>
                    </div>

                    <div class="space-y-3 border-b border-slate-200 p-4 dark:border-zinc-700">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                            <div>
                                <label for="sale-quote" class="mb-1 block text-xs font-medium text-slate-600 dark:text-zinc-300">Presupuesto (opcional)</label>
                                <select id="sale-quote" wire:model.live="quoteId" class="w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                    <option value="">Venta directa</option>
                                    @foreach ($quotes as $quote)<option value="{{ $quote->id }}">{{ $quote->folio }} · vence {{ $quote->expires_at?->format('d/m/Y') }}</option>@endforeach
                                </select>
                                @error('quoteId')<p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="sale-customer" class="mb-1 block text-xs font-medium text-slate-600 dark:text-zinc-300">Cliente (opcional)</label>
                                <select id="sale-customer" wire:model="customerId" class="w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                    <option value="">Público en general</option>
                                    @foreach ($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endforeach
                                </select>
                                @error('customerId')<p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div x-data="{ openDetails: {{ ($observation !== '' || $errors->has('observation')) ? 'true' : 'false' }} }" class="pt-0.5">
                            <button type="button" x-on:click="openDetails = ! openDetails" x-bind:aria-expanded="openDetails.toString()" aria-controls="sale-additional-details" class="flex min-h-10 w-full cursor-pointer items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-zinc-700 dark:bg-zinc-800/60 dark:text-zinc-300 dark:hover:bg-zinc-800">
                                <span>Detalles adicionales (notas)</span>
                                <svg class="h-4 w-4 transition-transform duration-150" x-bind:class="openDetails ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </button>
                            <div id="sale-additional-details" x-show="openDetails" x-cloak class="mt-3 rounded-lg border border-slate-200/80 bg-slate-50/50 p-3 dark:border-zinc-700/80 dark:bg-zinc-800/30">
                                <label for="sale-observation" class="mb-1 block text-xs font-medium text-slate-600 dark:text-zinc-300">Observaciones</label>
                                <textarea id="sale-observation" wire:model="observation" rows="2" placeholder="Notas internas de la venta..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder-zinc-500"></textarea>
                                @error('observation')<p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="flex-1 space-y-2.5 overflow-y-auto p-4 lg:min-h-[180px]">
                        @error('lines')<div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">{{ $message }}</div>@enderror
                        @forelse ($lines as $index => $line)
                            <div wire:key="sale-line-{{ $line['product_id'] }}" class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 transition-colors dark:border-zinc-700/80 dark:bg-zinc-800/50">
                                <div class="mb-2 flex items-start justify-between gap-2"><p class="min-w-0 text-sm font-semibold leading-snug text-slate-900 dark:text-zinc-100">{{ $line['name'] }}</p><button type="button" wire:click="removeLine({{ $index }})" aria-label="Quitar {{ $line['name'] }}" class="inline-flex min-h-10 min-w-10 shrink-0 cursor-pointer items-center justify-center rounded text-rose-600 transition-colors hover:bg-rose-100 hover:text-rose-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 dark:text-rose-400 dark:hover:bg-rose-950/60 dark:hover:text-rose-300"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21-1.068 13.883A2.25 2.25 0 0 1 15.656 21H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0H4.772m10.978-.39v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201V5.4" /></svg></button></div>
                                <div class="grid grid-cols-12 items-end gap-2">
                                    <div class="col-span-7"><label for="sale-quantity-{{ $index }}" class="mb-1 block text-xs font-medium text-slate-600 dark:text-zinc-400">Cantidad</label><div class="flex min-h-10 items-center overflow-hidden rounded-md border border-slate-300 bg-white focus-within:border-emerald-600 focus-within:ring-2 focus-within:ring-emerald-600/20 dark:border-zinc-700 dark:bg-zinc-900"><button type="button" wire:click="decrementLine({{ $index }})" aria-label="Disminuir cantidad de {{ $line['name'] }}" class="min-h-10 min-w-10 cursor-pointer text-sm font-bold text-slate-600 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-emerald-600 dark:text-zinc-300 dark:hover:bg-zinc-800">−</button><input id="sale-quantity-{{ $index }}" type="number" min="0.001" step="0.001" wire:model.live="lines.{{ $index }}.quantity" aria-describedby="sale-quantity-error-{{ $index }}" @error("lines.$index.quantity") aria-invalid="true" @enderror class="min-w-0 flex-1 border-0 bg-transparent px-1 py-2 text-center text-sm font-medium tabular-nums text-slate-900 focus:outline-none focus:ring-0 dark:text-zinc-100" /><button type="button" wire:click="incrementLine({{ $index }})" aria-label="Aumentar cantidad de {{ $line['name'] }}" class="min-h-10 min-w-10 cursor-pointer text-sm font-bold text-slate-600 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-emerald-600 dark:text-zinc-300 dark:hover:bg-zinc-800">+</button></div></div>
                                    <div class="col-span-5 text-right"><span class="block text-xs font-medium text-slate-600 dark:text-zinc-400">Precio unitario</span><span class="mt-2 block text-sm font-semibold tabular-nums text-slate-800 dark:text-zinc-200">${{ number_format((float) $line['unit_price'], 2) }}</span></div>
                                </div>
                                @error("lines.$index.quantity")<p id="sale-quantity-error-{{ $index }}" class="mt-2 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                <div class="mt-2 flex items-center justify-between border-t border-slate-200/80 pt-2 text-xs dark:border-zinc-700"><span class="text-slate-500 dark:text-zinc-400">Subtotal</span><span class="font-semibold tabular-nums text-slate-800 dark:text-zinc-200">${{ number_format((float) $line['quantity'] * (float) $line['unit_price'], 2) }}</span></div>
                            </div>
                        @empty
                            <div class="flex flex-col items-center justify-center py-10 text-center"><div class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-zinc-800 dark:text-zinc-500"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-19.5 0v6A2.25 2.25 0 0 0 4.5 21h15a2.25 2.25 0 0 0 2.25-2.25v-6m-19.5 0h19.5" /></svg></div><p class="text-sm font-medium text-slate-700 dark:text-zinc-300">La venta está vacía</p><p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Selecciona productos con existencia para comenzar.</p></div>
                        @endforelse
                    </div>

                    <div class="sticky bottom-0 z-10 border-t border-slate-200 bg-slate-50/95 p-4 shadow-[0_-8px_20px_-18px_rgb(15_23_42_/_0.45)] backdrop-blur-sm lg:static lg:shadow-none lg:backdrop-blur-none dark:border-zinc-700 dark:bg-zinc-800/95">
                        <dl class="space-y-1.5 text-sm" aria-live="polite">
                            <div class="flex items-center justify-between text-slate-600 dark:text-zinc-400">
                                <dt>Subtotal antes de IVA</dt>
                                <dd class="font-medium tabular-nums text-slate-800 dark:text-zinc-200">${{ number_format((float) $subtotal, 2) }}</dd>
                            </div>
                            <div class="flex items-center justify-between text-slate-600 dark:text-zinc-400">
                                <dt>IVA incluido en el precio</dt>
                                <dd class="font-medium tabular-nums text-slate-800 dark:text-zinc-200">${{ number_format((float) $taxTotal, 2) }}</dd>
                            </div>
                            <div class="flex items-center justify-between border-t border-slate-200 pt-2 text-lg font-bold text-slate-900 dark:border-zinc-700 dark:text-white">
                                <dt>Total</dt>
                                <dd class="text-xl tabular-nums">${{ number_format((float) $total, 2) }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4 space-y-3 border-t border-slate-200 pt-4 dark:border-zinc-700">
                            <div class="flex items-center justify-between gap-3"><div><h3 class="text-sm font-semibold text-slate-900 dark:text-zinc-100">Pago completo</h3><p class="text-xs text-slate-600 dark:text-zinc-400">El total debe coincidir con la venta.</p></div>@if (count($payments) < 2)<button type="button" wire:click="addPaymentMethod" class="min-h-10 cursor-pointer rounded-md px-3 text-xs font-semibold text-emerald-700 transition-colors hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:text-emerald-400 dark:hover:bg-emerald-950/40">Dividir pago</button>@endif</div>
                            @foreach ($payments as $index => $payment)
                                @php
                                    $isCashPayment = in_array((int) ($payment['payment_method_id'] ?? 0), $cashMethodIds, true);
                                    $cashState = $this->cashStateForPayment($index);
                                @endphp
                                <div wire:key="sale-payment-{{ $index }}" class="rounded-lg border border-slate-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                                    <div class="flex items-start justify-between gap-2"><label for="sale-payment-method-{{ $index }}" class="flex-1 text-xs font-medium text-slate-600 dark:text-zinc-300">Método de pago<select id="sale-payment-method-{{ $index }}" wire:model.live="payments.{{ $index }}.payment_method_id" class="mt-1 w-full cursor-pointer rounded-md border border-slate-300 bg-white px-2.5 py-2 text-sm text-slate-800 focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200"><option value="">Selecciona un método</option>@foreach ($methods as $method)<option value="{{ $method->id }}">{{ $method->name }}</option>@endforeach</select></label>@if (count($payments) > 1)<button type="button" wire:click="removePaymentMethod({{ $index }})" aria-label="Quitar método de pago {{ $index + 1 }}" class="mt-5 inline-flex min-h-10 min-w-10 cursor-pointer items-center justify-center rounded text-rose-600 transition-colors hover:bg-rose-100 hover:text-rose-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 dark:text-rose-400 dark:hover:bg-rose-950/50 dark:hover:text-rose-300"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg></button>@endif</div>
                                    <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2"><label for="sale-payment-amount-{{ $index }}" class="text-xs font-medium text-slate-600 dark:text-zinc-300">Importe<input id="sale-payment-amount-{{ $index }}" type="number" min="0.01" step="0.01" wire:model.live="payments.{{ $index }}.amount" @readonly($index === 1) class="mt-1 w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-right text-sm tabular-nums text-slate-900 read-only:bg-slate-100 focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:read-only:bg-zinc-800/70" /></label><label for="sale-payment-reference-{{ $index }}" class="text-xs font-medium text-slate-600 dark:text-zinc-300">Referencia<input id="sale-payment-reference-{{ $index }}" wire:model="payments.{{ $index }}.reference" placeholder="Opcional" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:placeholder-zinc-500" /></label></div>
                                    @if ($isCashPayment)
                                        <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 dark:border-emerald-900 dark:bg-emerald-950/30">
                                            <label for="sale-cash-received-{{ $index }}" class="block text-xs font-semibold text-emerald-950 dark:text-emerald-200">
                                                Efectivo recibido
                                                <span class="relative mt-1 block">
                                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500 dark:text-zinc-400" aria-hidden="true">$</span>
                                                    <input id="sale-cash-received-{{ $index }}" type="number" min="0" step="0.01" inputmode="decimal" wire:model.live.debounce.250ms="payments.{{ $index }}.cash_received" aria-describedby="sale-cash-help-{{ $index }} sale-cash-error-{{ $index }}" @error("payments.$index.cash_received") aria-invalid="true" @enderror class="min-h-11 w-full rounded-md border border-emerald-300 bg-white py-2 pl-7 pr-3 text-right text-base font-semibold tabular-nums text-slate-950 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-emerald-800 dark:bg-zinc-900 dark:text-white" placeholder="0.00" />
                                                </span>
                                            </label>
                                            <p id="sale-cash-help-{{ $index }}" class="mt-1 text-xs text-emerald-800 dark:text-emerald-300">Captura el billete o la cantidad entregada por el cliente.</p>

                                            <div class="mt-3 flex items-center justify-between gap-3 border-t border-emerald-200 pt-3 dark:border-emerald-900" aria-live="polite" aria-atomic="true">
                                                <span class="text-sm font-medium text-emerald-950 dark:text-emerald-200">Cambio para el cliente</span>
                                                <span class="text-xl font-bold tabular-nums text-emerald-800 dark:text-emerald-300">${{ $cashState['change'] }}</span>
                                            </div>

                                            @if (($payment['cash_received'] ?? '') !== '' && ! $cashState['sufficient'])
                                                <p role="status" class="mt-2 text-xs font-semibold text-amber-800 dark:text-amber-300">Faltan ${{ $cashState['shortfall'] }} para cubrir este pago.</p>
                                            @endif
                                            @error("payments.$index.cash_received")<p id="sale-cash-error-{{ $index }}" role="alert" class="mt-2 text-xs font-medium text-rose-700 dark:text-rose-400">{{ $message }}</p>@enderror
                                        </div>
                                    @endif
                                    @error("payments.$index.payment_method_id")<p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                    @error("payments.$index.amount")<p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                            @error('payments')<div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">{{ $message }}</div>@enderror
                        </div>

                        <div class="mt-4 flex flex-col gap-2">
                            <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:cursor-not-allowed disabled:opacity-60">
                                <svg wire:loading.remove wire:target="submit" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                <svg wire:loading wire:target="submit" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                <span>Registrar venta y cobrar</span>
                            </button>
                            <x-w-button label="Cancelar" flat class="w-full" :href="route('sales.index')" wire:navigate />
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </form>
</div>
