<div class="space-y-4" x-on:product-selected.window="selectProduct($event.detail.product)" x-data="{
    lines: $wire.entangle('lines'),
    direction: $wire.entangle('direction'),
    adjustmentType: $wire.entangle('adjustmentType'),
    typeOptionsByDirection: @js($typeOptionsByDirection),
    errors: {},
    get availableTypeOptions() {
        return this.direction ? (this.typeOptionsByDirection[this.direction] ?? []) : [];
    },
    get summary() {
        let entries = 0;
        let exits = 0;
        let impact = 0;
        for (const line of this.lines) {
            const diff = this.lineDifference(line);
            const cost = Number(line.unit_cost) || 0;
            entries += Math.max(diff, 0);
            exits += Math.abs(Math.min(diff, 0));
            impact += Math.abs(diff * cost);
        }
        return {
            products: this.lines.length,
            entries: Math.round(entries),
            exits: Math.round(exits),
            impact: +impact.toFixed(2),
        };
    },
    suggestedQuantity(before) {
        const qty = Math.round(Number(before) || 0);
        if (this.direction === 'entry') return qty + 1;
        if (this.direction === 'exit') return Math.max(qty - 1, 0);
        return qty;
    },
    onDirectionChange() {
        if (!this.direction) {
            this.direction = null;
            this.adjustmentType = null;
        } else {
            const opts = this.availableTypeOptions;
            this.adjustmentType = opts.length > 0 ? opts[0].code : null;
        }
        this.errors = {};
        this.recalculateSuggestedQuantities();
    },
    onAdjustmentTypeChange() {
        this.recalculateSuggestedQuantities();
    },
    recalculateSuggestedQuantities() {
        this.lines = this.lines.map((line) => ({
            ...line,
            quantity_after: String(this.suggestedQuantity(line.quantity_before)),
        }));
    },
    isSelected(productId) {
        return this.lines.some((line) => Number(line.product_id) === Number(productId));
    },
    selectProduct(product) {
        if (this.isSelected(product.id)) return;
        const before = Math.round(Number(product.physical_stock) || 0);
        const after = this.suggestedQuantity(before);
        this.lines.push({
            product_id: product.id,
            name: product.name,
            sku: product.sku,
            quantity_before: String(before),
            quantity_after: String(after),
            unit_cost: String(product.cost ?? 0),
            reserved_quantity: String(product.reserved_stock ?? 0),
        });
    },
    removeLine(index) {
        this.lines.splice(index, 1);
        this.errors = {};
    },
    lineDifference(line) {
        const before = Math.round(Number(line.quantity_before) || 0);
        const after = line.quantity_after === '' || line.quantity_after === null ? 0 : Math.round(Number(line.quantity_after) || 0);
        return after - before;
    },
    lineDifferenceClass(line) {
        const diff = this.lineDifference(line);
        if (diff > 0) return 'text-emerald-700 dark:text-emerald-400';
        if (diff < 0) return 'text-rose-700 dark:text-rose-400';
        return 'text-slate-500 dark:text-zinc-400';
    },
    lineImpact(line) {
        const diff = this.lineDifference(line);
        const cost = Number(line.unit_cost) || 0;
        return Math.abs(diff * cost);
    },
    formatQty(val) {
        return Math.round(Number(val || 0)).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    },
    formatMoney(val) {
        return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },
    formatDiff(line) {
        const diff = this.lineDifference(line);
        return (diff > 0 ? '+' : '') + this.formatQty(diff);
    },
    lineError(index) {
        const msgs = this.errors[`lines.${index}.quantity_after`] ?? this.errors[`lines.${index}.product_id`];
        return Array.isArray(msgs) && msgs.length > 0 ? msgs[0] : null;
    },
}">
    <div class="hidden" wire:key="errors-{{ md5(json_encode($errors->getMessages())) }}" x-init="errors = @js($errors->getMessages())"></div>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-2xl">Nuevo ajuste de
                    inventario</h1>
                <span
                    class="inline-flex rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">Pendiente</span>
            </div>
            <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">Guardar no modifica existencias hasta que el
                ajuste sea autorizado.</p>
        </div>
        <x-w-button label="Volver" icon="arrow-left" flat :href="route('inventory-adjustments.index')" wire:navigate />
    </div>

    <form wire:submit="save">
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 lg:items-start">
            <section
                class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 lg:col-span-7 xl:col-span-8 dark:border-zinc-700 dark:bg-zinc-900">
                {{-- Encabezado y barra de búsqueda / filtro --}}
                <div class="mb-4 flex flex-col gap-3 border-b border-slate-100 pb-4 dark:border-zinc-800 xl:flex-row xl:items-center xl:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">
                            Catálogo de productos
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">
                            Haz clic en una tarjeta para agregarla al ajuste.
                        </p>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <div class="sm:w-48">
                            <x-w-select
                                id="adjustment-category"
                                wire:model.live="categoryId"
                                :options="$categories"
                                option-label="name"
                                option-value="id"
                                placeholder="Todas las categorías"
                            />
                        </div>

                        <div class="flex-1 sm:w-64">
                            <livewire:components.product-search module="inventory-adjustments" cards wire:model.live="productSearch" :category-id="$categoryId" wire:key="product-search" />
                        </div>
                    </div>
                </div>

                {{-- Leyenda de estados --}}
                <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600 dark:text-zinc-400">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                        Seleccionado
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                        Stock bajo
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full bg-sky-600"></span>
                        Sin stock
                    </span>
                </div>

                {{-- Grid de tarjetas de productos --}}
                <div id="product-search-cards" data-search-results data-term="{{ trim($productSearch) }}">
                @if ($catalogProducts->isNotEmpty())
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                        @foreach ($catalogProducts as $product)
                            @php
                                $physical = (float) ($product->physical_stock ?? 0);
                                $reserved = (float) ($product->reserved_stock ?? 0);
                                $available = $physical - $reserved;
                                $stockLabel = rtrim(rtrim(number_format($physical, 2, '.', ''), '0'), '.');
                                $availableLabel = rtrim(rtrim(number_format($available, 2, '.', ''), '0'), '.');
                                $minStock = (float) ($product->min_stock ?? 0);

                                $isOutOfStock = $physical <= 0;
                                $isLowStock = ! $isOutOfStock && $minStock > 0 && $physical <= $minStock;
                                $skuLabel = $product->sku ?: ($product->barcode ?: '#' . $product->id);

                                $baseCardClasses = match (true) {
                                    $isOutOfStock => 'border-sky-200 bg-sky-50/50 hover:border-sky-300 dark:border-sky-900/60 dark:bg-sky-950/20 dark:hover:border-sky-800',
                                    $isLowStock => 'border-amber-300 bg-amber-50/50 hover:border-amber-400 dark:border-amber-700/60 dark:bg-amber-950/20 dark:hover:border-amber-600',
                                    default => 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/70 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-600 dark:hover:bg-zinc-800/70',
                                };
                            @endphp

                            <button
                                type="button"
                                wire:key="adjustment-product-{{ $product->id }}"
                                data-id="{{ $product->id }}"
                                x-on:click="$wire.productSearch ? $dispatch('product-pick', {{ $product->id }}) : selectProduct({
                                    id: {{ $product->id }},
                                    name: @js($product->name),
                                    sku: @js($skuLabel),
                                    physical_stock: {{ $physical }},
                                    reserved_stock: {{ $reserved }},
                                    cost: {{ (float) ($product->cost ?? 0) }},
                                })"
                                x-bind:disabled="isSelected({{ $product->id }})"
                                x-bind:class="isSelected({{ $product->id }}) ? 'border-emerald-600 bg-emerald-50/70 ring-1 ring-emerald-600/20 dark:border-emerald-500 dark:bg-emerald-950/30 dark:ring-emerald-500/20' : '{{ $baseCardClasses }}'"
                                class="group flex min-h-[124px] cursor-pointer flex-col justify-between rounded-xl border p-3.5 text-left transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 aria-[current]:outline-2 aria-[current]:outline-offset-2 aria-[current]:outline-emerald-600 disabled:cursor-default"
                            >
                                <div class="w-full space-y-2">
                                    {{-- Fila superior: SKU + Badge de stock --}}
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="truncate rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-medium text-slate-600 dark:bg-zinc-800 dark:text-zinc-400">
                                            {{ $skuLabel }}
                                        </span>

                                        @if ($isOutOfStock)
                                            <span class="inline-flex shrink-0 items-center gap-1 rounded-md bg-sky-100 px-1.5 py-0.5 text-xs font-semibold text-sky-800 dark:bg-sky-900/50 dark:text-sky-300">
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                                </svg>
                                                Sin stock
                                            </span>
                                        @elseif ($isLowStock)
                                            <span class="inline-flex shrink-0 items-center gap-1 rounded-md bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/50 dark:text-amber-300">
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126Z" />
                                                </svg>
                                                Bajo: {{ $stockLabel }}
                                            </span>
                                        @else
                                            <span class="inline-flex shrink-0 items-center rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-medium tabular-nums text-slate-700 dark:bg-zinc-800 dark:text-zinc-300">
                                                Stock: {{ $stockLabel }}
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Nombre del producto --}}
                                    <p class="line-clamp-2 text-sm font-semibold leading-snug text-slate-900 dark:text-zinc-100" title="{{ $product->name }}">
                                        {{ $product->name }}
                                    </p>
                                </div>

                                {{-- Pie de tarjeta: Disponible + Indicador de selección --}}
                                <div class="mt-3 flex w-full items-end justify-between gap-2 pt-1">
                                    <div>
                                        <span class="block text-xs font-medium text-slate-600 dark:text-zinc-400">
                                            Disponible
                                        </span>
                                        <span class="text-sm font-semibold tabular-nums text-slate-800 dark:text-zinc-200">
                                            {{ $availableLabel }}
                                        </span>
                                    </div>

                                    <span x-show="isSelected({{ $product->id }})" x-cloak class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2 py-1 text-xs font-semibold text-white dark:bg-emerald-600">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                        <span>Agregado</span>
                                    </span>
                                    <span x-show="!isSelected({{ $product->id }})" class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600 transition-colors group-hover:bg-slate-200 group-hover:text-slate-900 dark:bg-zinc-800 dark:text-zinc-300 dark:group-hover:bg-zinc-700 dark:group-hover:text-white">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                        </svg>
                                    </span>
                                </div>
                            </button>
                        @endforeach
                    </div>

                    {{-- Paginación del catálogo --}}
                    @if ($catalogProducts->hasPages())
                        <div class="mt-4 border-t border-slate-100 pt-4 dark:border-zinc-800">
                            {{ $catalogProducts->links() }}
                        </div>
                    @endif
                @elseif (trim($productSearch) !== '')
                    @include('livewire.components.product-search-empty')
                @else
                    <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-6 py-14 text-center dark:border-zinc-700">
                        <svg class="mb-3 h-10 w-10 text-slate-300 dark:text-zinc-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <p class="text-sm font-medium text-slate-700 dark:text-zinc-300">
                            No se encontraron productos
                        </p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">
                            Cambia la categoría o usa el buscador.
                        </p>
                        @if ($categoryId)
                            <div class="mt-3">
                                <x-w-button outline sm label="Limpiar filtros" wire:click="$set('categoryId', null)" />
                            </div>
                        @endif
                    </div>
                @endif
                </div>
            </section>

            <aside class="lg:sticky lg:top-4 lg:col-span-5 xl:col-span-4">
                <div
                    class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 lg:max-h-[calc(100vh-2rem)] lg:overflow-y-auto">
                    <div
                        class="border-b border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800/70">
                        <h2 class="text-sm font-semibold text-slate-950 dark:text-white">Detalle del ajuste <span
                                class="float-right rounded-md bg-slate-200 px-2 py-0.5 text-xs dark:bg-zinc-700"
                                x-text="`${lines.length} ítems`"></span></h2>
                    </div>
                    <div class="space-y-4 p-4">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-950 dark:text-white">Almacén: {{ $warehouse?->name }}</h3>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                            <div>
                                <x-w-select id="adjustment-direction" label="Movimiento" wire:model.live="direction" placeholder="Seleccione una opción"
                                    :options="$directionOptions" option-key-value />
                            </div>
                            <div>
                                <x-w-select id="adjustment-type" label="Tipo de ajuste" placeholder="Seleccione una opción"
                                    wire:key="adjustment-type-{{ $direction ?? 'none' }}" wire:model.live="adjustmentType"
                                    :options="$typeOptions" option-key-value :disabled="blank($direction)" />
                            </div>
                        </div>
                        <div>
                            <x-w-textarea label="Motivo" id="adjustment-reason" wire:model="reason" rows="4" maxlength="255"
                                placeholder="Describe la causa del ajuste"/>
                        </div>
                    </div>
                    <div class="border-t border-slate-200 p-4 dark:border-zinc-800">
                        <div class="mb-3 flex items-center justify-between">
                            <h2 class="text-base font-semibold text-slate-950 dark:text-white">Productos seleccionados
                            </h2>
                            <span class="text-xs text-slate-500 dark:text-zinc-400"
                                x-text="`${lines.length} ${lines.length === 1 ? 'producto' : 'productos'}`"></span>
                        </div>

                        <div class="max-h-96 overflow-y-auto space-y-3">
                            <template x-for="(line, index) in lines" :key="line.product_id">
                                <div class="rounded-xl border border-slate-200 p-3 dark:border-zinc-700">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-950 dark:text-white"
                                                x-text="line.name"></p>
                                            <p class="mt-0.5 font-mono text-xs text-slate-500 dark:text-zinc-400"
                                                x-text="line.sku ?? ('#' + line.product_id)"></p>
                                        </div>
                                        <button type="button" x-on:click="removeLine(index)"
                                            x-bind:aria-label="'Quitar ' + line.name"
                                            class="flex min-h-10 min-w-10 cursor-pointer items-center justify-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-rose-600 dark:hover:bg-rose-950/30 dark:hover:text-rose-400">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                                stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
                                        <div>
                                            <span
                                                class="block text-xs font-medium text-slate-500 dark:text-zinc-400">Actual</span>
                                            <span
                                                class="mt-1 block text-sm font-semibold tabular-nums text-slate-900 dark:text-zinc-200"
                                                x-text="formatQty(line.quantity_before)"></span>
                                        </div>
                                        <div>
                                            <x-w-number type="number" min="0" step="1"
                                                x-model="line.quantity_after"
                                                label="Nueva cantidad" x-bind:id="'adjustment-after-' + index" />
                                        </div>
                                        <div class="text-right">
                                            <span
                                                class="block text-xs font-medium text-slate-500 dark:text-zinc-400">Diferencia</span>
                                            <span
                                                class="mt-1 block text-sm font-bold tabular-nums"
                                                x-bind:class="lineDifferenceClass(line)"
                                                x-text="formatDiff(line)"></span>
                                            <span
                                                class="block text-xs text-slate-400"
                                                x-text="'$' + formatMoney(lineImpact(line))"></span>
                                        </div>
                                    </div>
                                    <p x-show="lineError(index)" x-text="lineError(index)"
                                        x-bind:id="'adjustment-line-error-' + index"
                                        class="mt-2 text-xs text-rose-600 dark:text-rose-400"></p>
                                </div>
                            </template>

                            <div x-show="lines.length === 0"
                                class="rounded-xl border border-dashed border-slate-300 px-5 py-10 text-center dark:border-zinc-700">
                                <p class="text-sm font-medium text-slate-700 dark:text-zinc-300">Aún no agregas productos</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-zinc-500">Selecciona productos del
                                    catálogo para capturar el ajuste.</p>
                            </div>
                        </div>
                        @error('lines')
                        <p class="mt-2 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="border-t border-slate-200 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800/70">
                        <h2 class="text-sm font-semibold text-slate-950 dark:text-white">Resumen del ajuste</h2>
                    </div>
                    <dl class="space-y-3 p-4 text-sm" aria-live="polite">
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-600 dark:text-zinc-400">Productos</dt>
                            <dd class="font-semibold tabular-nums text-slate-950 dark:text-white"
                                x-text="summary.products"></dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-600 dark:text-zinc-400">Entradas</dt>
                            <dd class="font-semibold tabular-nums text-emerald-700 dark:text-emerald-400"
                                x-text="'+' + formatQty(summary.entries)"></dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-600 dark:text-zinc-400">Salidas</dt>
                            <dd class="font-semibold tabular-nums text-rose-700 dark:text-rose-400"
                                x-text="'-' + formatQty(summary.exits)"></dd>
                        </div>
                        <div
                            class="flex items-center justify-between border-t border-slate-200 pt-3 dark:border-zinc-700">
                            <dt class="font-medium text-slate-700 dark:text-zinc-300">Impacto valuado</dt>
                            <dd class="text-lg font-bold tabular-nums text-slate-950 dark:text-white"
                                x-text="'$' + formatMoney(summary.impact)"></dd>
                        </div>
                    </dl>
                    <div
                        class="space-y-2 border-t border-slate-200 bg-slate-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-800/60">
                        <x-w-button label="Guardar como pendiente" icon="bookmark" secondary  wire:click="save" class="w-full" />                 
                        @can('inventory-adjustments.apply')
                            <x-w-button label="Autorizar y aplicar" icon="check" primary wire:click="saveAndApply" wire:confirm="¿Guardar, autorizar y aplicar este ajuste ahora?" class="w-full" />
                        @endcan
                        <p class="pt-1 text-xs leading-5 text-slate-500 dark:text-zinc-400">La autorización actualizará
                            el saldo físico y creará un movimiento por producto en el kardex.</p>
                    </div>
                </div>
            </aside>
        </div>
    </form>
</div>
