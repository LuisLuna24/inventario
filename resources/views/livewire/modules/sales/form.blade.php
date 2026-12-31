<div class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">Nueva venta</h1>
                <span
                    class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold {{ $hasOpenSession ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300' : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300' }}">
                    {{ $hasOpenSession ? 'Caja abierta' : 'Sin caja abierta' }}
                </span>
            </div>
            <p class="mt-0.5 text-sm text-slate-600 dark:text-zinc-400">{{ now()->format('d/m/Y H:i') }} · El precio del
                catálogo ya incluye el IVA indicado.</p>
        </div>
        <div><x-w-button label="Volver" icon="arrow-left" flat :href="route('sales.index')" wire:navigate /></div>
    </div>

    @unless ($hasOpenSession)
        <x-w-alert warning title="No hay una sesión de caja abierta">
            <p class="text-sm">Puedes registrar pagos con tarjeta o transferencia. Abre una caja si recibirás
                efectivo.</p>
            <div class="mt-2">
                <x-w-button sm warning outline label="Ir a cajas" :href="route('cash-registers.index')" wire:navigate />
            </div>
        </x-w-alert>
    @endunless

    @if($cashSessions->isNotEmpty())
        <div class="sm:max-w-sm">
            <x-w-native-select label="Turno para pagos en efectivo" wire:model="cashSessionId">
                <option value="">Selecciona un turno</option>
                @foreach($cashSessions as $session)
                    <option value="{{ $session->id }}">{{ $session->cashRegister?->name }} · Turno #{{ $session->id }} ·
                        {{ $session->responsibleUser?->name }}
                    </option>
                @endforeach
            </x-w-native-select>
        </div>
    @endif

    <form x-data="posCart({
            mode: 'sale',
            lines: @js($lines),
            payments: @js($payments),
            cashMethodIds: @js($cashMethodIds),
        })" x-on:pos-lines-synced.window="syncLinesFromServer($event.detail.lines)"
        x-on:product-selected.window="selectProduct($event.detail.product)" @submit.prevent="submitForm()">
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 lg:items-start">
            <section
                class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-zinc-700 dark:bg-zinc-900 lg:col-span-7 xl:col-span-8">
                <div class="mb-4 flex flex-col gap-3 border-b border-slate-100 pb-4 dark:border-zinc-800">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Catálogo de productos</h2>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">Haz clic en una tarjeta para agregar; los
                            productos agotados no se pueden vender.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="w-full sm:w-48">
                            <x-w-select id="sale-catalog-category" wire:model.live="categoryId" :options="$categories"
                                option-label="name" option-value="id" placeholder="Todas las categorías" />
                        </div>
                        <div class="grow sm:w-64">
                            <livewire:components.product-search module="sales" cards wire:model.live="productSearch"
                                :category-id="$categoryId" :prices="$quotedPrices" wire:key="product-search" />
                        </div>
                    </div>
                </div>

                <div
                    class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600 dark:text-zinc-400">
                    <span class="inline-flex items-center gap-1.5"><span
                        class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>Seleccionado</span>
                    <span class="inline-flex items-center gap-1.5"><span
                        class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>Stock bajo</span>
                    <span class="inline-flex items-center gap-1.5"><span
                        class="h-2.5 w-2.5 rounded-full bg-rose-600"></span>Sin stock</span>
                </div>

                <div id="product-search-cards" data-search-results data-term="{{ trim($productSearch) }}"
                    class="transition-opacity" wire:loading.class="opacity-60"
                    wire:target="productSearch,categoryId,gotoPage,nextPage,previousPage">
                    @if ($products->isNotEmpty())
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            @foreach ($products as $product)
                                @php
                                                                $available = max((float) $product->physical_stock - (float)
                                        $product->reserved_stock, 0);
                                    $availableLabel = rtrim(rtrim(number_format($available, 3, '.', ''), '0'), '.');
                                    $isOutOfStock = $available < 1;
                                    $price = $quotedPrices[$product->id] ?? $product->price;
                                    $isLowStock = !$isOutOfStock && (float) $product->min_stock > 0 && $available <=
                                        (float) $product->min_stock;
                                    $baseCardClasses = match (true) {
                                        $isOutOfStock => 'border-rose-200 bg-rose-50/40 dark:border-rose-900/60
                                                                dark:bg-rose-950/20',
                                        $isLowStock => 'border-amber-300 bg-amber-50/50 hover:border-amber-400
                                                                dark:border-amber-700/60 dark:bg-amber-950/20 dark:hover:border-amber-600',
                                        default => 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/70
                                                                dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-600
                                                                dark:hover:bg-zinc-800/70',
                                    };
                                    $productPayload = [
                                        'id' => $product->id,
                                        'name' => $product->name,
                                        'unit_price' => (string) $price,
                                        'apply_iva' => (bool) $product->apply_iva,
                                        'max_stock' => floor($available),
                                    ];
                                @endphp
                                <button type="button" wire:key="sale-catalog-product-{{ $product->id }}"
                                    data-id="{{ $product->id }}"
                                    x-on:click="$wire.productSearch ? $dispatch('product-pick', {{ $product->id }}) : selectProduct({{ Js::from($productPayload) }})"
                                    @disabled($isOutOfStock)
                                    x-bind:class="hasLine({{ $product->id }}) ? 'border-emerald-600 bg-emerald-50/70 ring-1 ring-emerald-600/20 dark:border-emerald-500 dark:bg-emerald-950/30 dark:ring-emerald-500/20' : '{{ $baseCardClasses }}'"
                                    class="group flex min-h-[124px] flex-col justify-between rounded-xl border p-3.5 text-left transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 aria-[current]:outline-2 aria-[current]:outline-offset-2 aria-[current]:outline-emerald-600 disabled:cursor-not-allowed disabled:opacity-70 {{ $isOutOfStock ? '' : 'cursor-pointer' }}">
                                    <div class="w-full space-y-2">
                                        <div class="flex items-start justify-between gap-2">
                                            <span
                                                class="truncate rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-medium text-slate-600 dark:bg-zinc-800 dark:text-zinc-400">{{
                                                $product->sku ?: ($product->barcode ?: '#' . $product->id) }}</span>
                                            @if ($isOutOfStock)
                                                <span
                                                    class="inline-flex shrink-0 items-center gap-1 rounded-md bg-rose-100 px-1.5 py-0.5 text-xs font-semibold text-rose-800 dark:bg-rose-900/50 dark:text-rose-300"><svg
                                                        class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                                        stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                                    </svg>Sin stock</span>
                                            @elseif ($isLowStock)
                                                <span
                                                    class="inline-flex shrink-0 items-center gap-1 rounded-md bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/50 dark:text-amber-300"><svg
                                                        class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                                        stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126Z" />
                                                    </svg>Bajo: {{ $availableLabel }}</span>
                                            @else
                                                <span
                                                    class="inline-flex shrink-0 items-center rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-medium tabular-nums text-slate-700 dark:bg-zinc-800 dark:text-zinc-300">Disp.:
                                                    {{ $availableLabel }}</span>
                                            @endif
                                        </div>
                                        <p
                                            class="line-clamp-2 text-sm font-semibold leading-snug text-slate-900 dark:text-zinc-100"
                                            title="{{ $product->name }}">{{ $product->name }}</p>
                                    </div>
                                    <div class="mt-3 flex w-full items-end justify-between gap-2 pt-1">
                                        <div><span
                                            class="block text-xs font-medium text-slate-600 dark:text-zinc-400">Precio</span><span
                                                class="text-sm font-semibold tabular-nums text-slate-800 dark:text-zinc-200">${{
                                                number_format((float) $price, 2) }}</span>@if ($product->apply_iva)<span
                                                    class="block text-xs text-slate-600 dark:text-zinc-400">IVA
                                                incluido</span>@endif</div>
                                        <span x-show="hasLine({{ $product->id }})" x-cloak
                                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2 py-1 text-xs font-semibold tabular-nums text-white"><svg
                                                class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                                                stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m4.5 12.75 6 6 9-13.5" />
                                            </svg><span x-text="formatQty(lineQty({{ $product->id }}))"></span></span>
                                        @unless ($isOutOfStock)
                                            <span x-show="!hasLine({{ $product->id }})"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600 transition-colors group-hover:bg-slate-200 group-hover:text-slate-900 dark:bg-zinc-800 dark:text-zinc-300 dark:group-hover:bg-zinc-700 dark:group-hover:text-white"><svg
                                                    class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                                    stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M12 4.5v15m7.5-7.5h-15" />
                                                </svg></span>
                                        @endunless
                                    </div>
                                </button>
                            @endforeach
                        </div>
                        @if ($products->hasPages())
                            <div class="mt-4 border-t border-slate-100 pt-4 dark:border-zinc-800">{{ $products->links()
                                }}</div>
                        @endif
                    @elseif (trim($productSearch) !== '')
                        @include('livewire.components.product-search-empty')
                    @else
                        <div
                            class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-6 py-14 text-center dark:border-zinc-700">
                            <svg class="mb-3 h-10 w-10 text-slate-300 dark:text-zinc-600" fill="none"
                                viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                            <p class="text-sm font-medium text-slate-700 dark:text-zinc-300">
                                {{ $categoryId ? 'No se encontraron productos' : 'Aún no hay productos activos' }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">
                                {{ $categoryId ? 'Cambia la categoría o usa el buscador.' : 'Los productos activos del
                                catálogo aparecerán aquí.' }}
                            </p>
                            @if ($categoryId)
                                <div class="mt-3"><x-w-button outline sm label="Limpiar filtros"
                            wire:click="$set('categoryId', null)" /></div>@endif
                        </div>
                    @endif
                </div>
            </section>

            <aside class="lg:sticky lg:top-4 lg:col-span-5 xl:col-span-4">
                <div
                    class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 lg:max-h-[calc(100vh-2rem)]">
                    <div
                        class="flex shrink-0 items-center justify-between border-b border-slate-200 bg-slate-50/70 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800/60">
                        <div class="flex items-center gap-2"><span
                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-600/10 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400"><svg
                                class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M2.25 8.25h19.5M3.75 4.5h16.5A1.5 1.5 0 0 1 21.75 6v12a1.5 1.5 0 0 1-1.5 1.5H3.75A1.5 1.5 0 0 1 2.25 18V6a1.5 1.5 0 0 1 1.5-1.5Zm3 10.5h2.25" />
                            </svg></span>
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Ticket de venta</h2>
                        </div>
                        <span
                            class="rounded-md bg-slate-200/80 px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-700 dark:bg-zinc-700 dark:text-zinc-200"
                            aria-live="polite"
                            x-text="`${lines.length} ${lines.length === 1 ? 'ítem' : 'ítems'}`"></span>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto">
                        <div class="space-y-3 border-b border-slate-200 p-4 dark:border-zinc-700">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-1">
                                <div>
                                    <x-w-select id="sale-quote" label="Presupuesto (opcional)" wire:model.live="quoteId"
                                        :options="$quotes->map(fn($quote) => [
        'id' => $quote->id,
        'label' => $quote->folio . ' · vence ' . $quote->expires_at?->format('d/m/Y'),
    ])->values()" option-label="label" option-value="id" placeholder="Venta directa" />
                                </div>
                                <div>
                                    <x-w-select id="sale-customer" label="Cliente (opcional)" wire:model="customerId"
                                        :options="$customers" option-label="name" option-value="id"
                                        placeholder="Público en general" />
                                </div>
                            </div>

                            <div
                                x-data="{ openDetails: {{ ($observation !== '' || $errors->has('observation')) ? 'true' : 'false' }} }"
                                class="pt-0.5">
                                <button type="button" x-on:click="openDetails = ! openDetails"
                                    x-bind:aria-expanded="openDetails.toString()"
                                    aria-controls="sale-additional-details"
                                    class="flex min-h-10 w-full cursor-pointer items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-zinc-700 dark:bg-zinc-800/60 dark:text-zinc-300 dark:hover:bg-zinc-800">
                                    <span>Detalles adicionales (notas)</span>
                                    <svg class="h-4 w-4 transition-transform duration-150"
                                        x-bind:class="openDetails ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24"
                                        stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>
                                <div id="sale-additional-details" x-show="openDetails" x-cloak
                                    class="mt-3 rounded-lg border border-slate-200/80 bg-slate-50/50 p-3 dark:border-zinc-700/80 dark:bg-zinc-800/30">
                                    <x-w-textarea id="sale-observation" label="Observaciones" wire:model="observation"
                                        rows="2" placeholder="Notas internas de la venta..." />
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2.5 p-4">
                            @error('lines')
                                <div role="alert"
                                    class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                    {{ $message }}
                            </div>@enderror
                            @if ($errors->has('lines.*'))
                                <div role="alert"
                                    class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                    {{ $errors->first('lines.*') }}
                            </div>@endif
                            <template x-for="(line, index) in lines" :key="line.product_id">
                                <div
                                    class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 transition-colors dark:border-zinc-700/80 dark:bg-zinc-800/50">
                                    <div class="mb-2 flex items-start justify-between gap-2">
                                        <p
                                            class="min-w-0 text-sm font-semibold leading-snug text-slate-900 dark:text-zinc-100"
                                            x-text="line.name"></p>
                                        <x-w-mini-button flat negative sm icon="trash" x-on:click="removeLine(index)"
                                            x-bind:aria-label="`Quitar ${line.name}`" class="shrink-0" />
                                    </div>
                                    <div class="grid grid-cols-12 items-start gap-2">
                                        <div class="col-span-7">
                                            <label x-bind:for="`sale-quantity-${index}`"
                                                class="mb-1 block text-xs font-medium text-slate-600 dark:text-zinc-400">Cantidad</label>
                                            <div
                                                x-effect="const id = `sale-quantity-${index}`; $el.querySelector('input').id = id">
                                                <x-w-number x-model="line.quantity" min="1" step="1"
                                                    x-on:input="onQuantityInput(index)"
                                                    x-on:change="onQuantityInput(index)" class="w-32" />
                                            </div>
                                        </div>
                                        <div class="col-span-5 text-right"><span
                                            class="block text-xs font-medium text-slate-600 dark:text-zinc-400">Precio
                                            unitario</span><span
                                                class="mt-3 block text-sm font-semibold tabular-nums text-slate-800 dark:text-zinc-200"
                                                x-text="`$${formatMoney(line.unit_price)}`"></span></div>
                                    </div>
                                    <div
                                        class="mt-2 flex items-center justify-between border-t border-slate-200/80 pt-2 text-xs dark:border-zinc-700">
                                        <span class="text-slate-500 dark:text-zinc-400">Subtotal</span><span
                                            class="font-semibold tabular-nums text-slate-800 dark:text-zinc-200"
                                            x-text="`$${formatMoney(lineSubtotal(line))}`"></span>
                                    </div>
                                </div>
                            </template>
                            <div x-show="lines.length === 0"
                                class="flex flex-col items-center justify-center py-8 text-center">
                                <div
                                    class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-zinc-800 dark:text-zinc-500">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75"
                                        stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-19.5 0v6A2.25 2.25 0 0 0 4.5 21h15a2.25 2.25 0 0 0 2.25-2.25v-6m-19.5 0h19.5" />
                                    </svg>
                                </div>
                                <p class="text-sm font-medium text-slate-700 dark:text-zinc-300">La venta está vacía</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Selecciona productos con
                                    existencia para comenzar.</p>
                            </div>
                        </div>

                        <div
                            class="border-t border-slate-200 bg-slate-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <dl class="space-y-1.5 text-sm" aria-live="polite">
                                <div class="flex items-center justify-between text-slate-600 dark:text-zinc-400">
                                    <dt>Subtotal antes de IVA</dt>
                                    <dd class="font-medium tabular-nums text-slate-800 dark:text-zinc-200"
                                        x-text="`$${formatMoney(totals.subtotal)}`"></dd>
                                </div>
                                <div class="flex items-center justify-between text-slate-600 dark:text-zinc-400">
                                    <dt>IVA incluido en el precio</dt>
                                    <dd class="font-medium tabular-nums text-slate-800 dark:text-zinc-200"
                                        x-text="`$${formatMoney(totals.tax)}`"></dd>
                                </div>
                                <div
                                    class="flex items-center justify-between border-t border-slate-200 pt-2 text-lg font-bold text-slate-900 dark:border-zinc-700 dark:text-white">
                                    <dt>Total</dt>
                                    <dd class="text-xl tabular-nums" x-text="`$${formatMoney(totals.total)}`"></dd>
                                </div>
                            </dl>

                            <div class="mt-4 space-y-3 border-t border-slate-200 pt-4 dark:border-zinc-700">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <h3 class="text-sm font-semibold text-slate-900 dark:text-zinc-100">Pago
                                            completo</h3>
                                        <p class="text-xs text-slate-600 dark:text-zinc-400">El total debe coincidir con
                                            la venta.</p>
                                    </div><x-w-button flat positive label="Dividir pago" x-show="payments.length < 2"
                                        x-on:click="addPaymentMethod()" />
                                </div>
                                <template x-for="(payment, index) in payments" :key="index">
                                    <div
                                        class="rounded-lg border border-slate-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                                        <div class="flex items-end justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div
                                                    x-effect="const id = `sale-payment-method-${index}`; $el.querySelector('select').id = id; $el.querySelector('label').htmlFor = id">
                                                    <x-w-native-select label="Método de pago"
                                                        placeholder="Seleccione un método de pago"
                                                        x-model="payment.payment_method_id" :options="$methods"
                                                        option-label="name" option-value="id" />
                                                </div>
                                            </div>
                                            <x-w-button flat negative icon="x-mark" class="mb-1 shrink-0"
                                                x-show="payments.length > 1" x-on:click="removePaymentMethod(index)"
                                                x-bind:aria-label="`Quitar método de pago ${index + 1}`" />
                                        </div>
                                        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                            <div
                                                x-effect="const id = `sale-payment-amount-${index}`; const input = $el.querySelector('input'); input.id = id; input.readOnly = index === 1; $el.querySelector('label').htmlFor = id">
                                                <x-w-input label="Importe" type="number" min="0" step="0.01"
                                                    inputmode="decimal" prefix="$" class="text-right tabular-nums"
                                                    x-model="payment.amount" x-on:input="syncPaymentAmounts()" />
                                            </div>
                                            <div
                                                x-effect="const id = `sale-payment-reference-${index}`; $el.querySelector('input').id = id; $el.querySelector('label').htmlFor = id">
                                                <x-w-input label="Referencia" placeholder="Opcional"
                                                    x-model="payment.reference" />
                                            </div>
                                        </div>
                                        <template x-if="isCashPayment(index)">
                                            <div
                                                class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 dark:border-emerald-900 dark:bg-emerald-950/30">
                                                <div
                                                    x-effect="const id = `sale-cash-received-${index}`; const input = $el.querySelector('input'); input.id = id; input.setAttribute('aria-describedby', `sale-cash-help-${index}`); $el.querySelector('label').htmlFor = id">
                                                    <x-w-input label="Efectivo recibido" type="number" min="0"
                                                        step="0.01" inputmode="decimal" prefix="$" placeholder="0.00"
                                                        class="text-right text-base font-semibold tabular-nums"
                                                        x-model="payment.cash_received" />
                                                </div>
                                                <p x-bind:id="`sale-cash-help-${index}`"
                                                    class="mt-1 text-xs text-emerald-800 dark:text-emerald-300">Captura
                                                    el billete o la cantidad entregada por el cliente.</p>

                                                <div
                                                    class="mt-3 flex items-center justify-between gap-3 border-t border-emerald-200 pt-3 dark:border-emerald-900"
                                                    aria-live="polite" aria-atomic="true">
                                                    <span
                                                        class="text-sm font-medium text-emerald-950 dark:text-emerald-200">Cambio
                                                        para el cliente</span>
                                                    <span
                                                        class="text-xl font-bold tabular-nums text-emerald-800 dark:text-emerald-300"
                                                        x-text="`$${formatMoney(cashState(index).change)}`"></span>
                                                </div>

                                                <p x-show="payment.cash_received !== '' && !cashState(index).sufficient"
                                                    x-cloak role="status"
                                                    class="mt-2 text-xs font-semibold text-amber-800 dark:text-amber-300"
                                                    x-text="`Faltan $${formatMoney(cashState(index).shortfall)} para cubrir este pago.`">
                                                </p>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                @if ($cashSessions->isEmpty())
                                    @error('cashSessionId')
                                        <div role="alert"
                                            class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                            {{ $message }}
                                    </div>@enderror
                                @endif
                                @error('payments')
                                    <div role="alert"
                                        class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                        {{ $message }}
                                </div>@enderror
                                @if ($errors->has('payments.*'))
                                    <div role="alert"
                                        class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                        {{ $errors->first('payments.*') }}
                                </div>@endif
                            </div>
                        </div>
                    </div>

                    <div
                        class="shrink-0 border-t border-slate-200 bg-slate-50/95 p-4 dark:border-zinc-700 dark:bg-zinc-800/95">
                        <div class="flex flex-col gap-2">
                            <x-w-button type="submit" positive icon="check" class="w-full" x-bind:disabled="submitting"
                                spinner="submit" label="Registrar venta y cobrar" />
                            <x-w-button label="Cancelar" flat class="w-full" :href="route('sales.index')"
                                wire:navigate />
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </form>
</div>