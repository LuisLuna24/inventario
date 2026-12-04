<div class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-2xl">Nuevo ajuste de inventario</h1>
                <span class="inline-flex rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">Pendiente</span>
            </div>
            <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">Guardar no modifica existencias hasta que el ajuste sea autorizado.</p>
        </div>
        <x-w-button label="Volver" icon="arrow-left" flat :href="route('inventory-adjustments.index')" wire:navigate />
    </div>

    <form wire:submit="save">
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 lg:items-start">
            <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 lg:col-span-7 xl:col-span-8 dark:border-zinc-700 dark:bg-zinc-900">
                <div>
                    <div class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-slate-950 dark:text-white">Catálogo de productos</h2>
                            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Haz clic en una tarjeta para agregarla al ajuste.</p>
                        </div>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <div>
                                <label for="adjustment-category" class="sr-only">Categoría</label>
                                <select id="adjustment-category" wire:model.live="categoryId" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 sm:w-48">
                                    <option value="">Todas las categorías</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="relative">
                                <label for="adjustment-product-search" class="sr-only">Buscar producto</label>
                                <input id="adjustment-product-search" type="search" wire:model.live.debounce.300ms="productSearch" placeholder="Nombre, SKU o código" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white py-2 pl-3 pr-10 text-sm text-slate-900 placeholder-slate-400 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white sm:w-64" />
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-4 text-xs text-slate-600 dark:text-zinc-400">
                        <span><span class="text-emerald-600">●</span> Seleccionado</span>
                        <span><span class="text-amber-500">●</span> Stock bajo</span>
                        <span><span class="text-sky-600">●</span> Sin stock</span>
                    </div>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        @forelse ($catalogProducts as $product)
                            @php
                                $selected = collect($lines)->contains(fn ($line) => (int) ($line['product_id'] ?? 0) === $product->id);
                                $physical = (float) ($product->physical_stock ?? 0);
                                $reserved = (float) ($product->reserved_stock ?? 0);
                                $lowStock = $physical > 0 && $physical <= (float) $product->min_stock;
                            @endphp
                            <button type="button" wire:key="adjustment-product-{{ $product->id }}" wire:click="selectProduct({{ $product->id }})" @disabled($selected) class="group flex min-h-[124px] w-full flex-col justify-between rounded-xl border p-3.5 text-left transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:cursor-default {{ $selected ? 'border-emerald-600 bg-emerald-50 dark:border-emerald-500 dark:bg-emerald-950/30' : ($lowStock ? 'cursor-pointer border-amber-600/60 bg-amber-50/40 dark:bg-amber-950/20' : 'cursor-pointer border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-600 dark:hover:bg-zinc-800') }}">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="truncate font-mono text-xs text-slate-500 dark:text-zinc-400">{{ $product->sku ?: ($product->barcode ?: '#'.$product->id) }}</span>
                                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $physical <= 0 ? 'Sin stock' : ($lowStock ? 'Bajo' : 'Stock') }}: {{ number_format($physical, 3) }}</span>
                                </div>
                                <p class="mt-2 line-clamp-2 text-sm font-semibold text-slate-950 dark:text-white">{{ $product->name }}</p>
                                <p class="mt-3 text-xs text-slate-500 dark:text-zinc-400">Disponible: {{ number_format($physical - $reserved, 3) }} <span class="float-right text-lg" aria-hidden="true">+</span></p>
                            </button>
                        @empty
                            <div class="col-span-full rounded-xl border border-dashed border-slate-300 px-5 py-10 text-center dark:border-zinc-700">
                                <p class="text-sm font-medium text-slate-700 dark:text-zinc-300">No se encontraron productos</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-zinc-500">Cambia la búsqueda o la categoría.</p>
                            </div>
                        @endforelse
                    </div>
                    @if ($catalogProducts->hasPages())
                        <div class="mt-4 border-t border-slate-200 pt-4 dark:border-zinc-800">{{ $catalogProducts->links() }}</div>
                    @endif
                </div>

            </section>

            <aside class="lg:sticky lg:top-4 lg:col-span-5 xl:col-span-4">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 lg:max-h-[calc(100vh-2rem)] lg:overflow-y-auto">
                    <div class="border-b border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800/70">
                        <h2 class="text-sm font-semibold text-slate-950 dark:text-white">Detalle del ajuste <span class="float-right rounded-md bg-slate-200 px-2 py-0.5 text-xs dark:bg-zinc-700">{{ count($lines) }} ítems</span></h2>
                    </div>
                    <div class="space-y-4 p-4">
                        <div>
                            <label for="adjustment-warehouse" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-zinc-300">Almacén</label>
                            <input id="adjustment-warehouse" value="{{ $warehouse?->name }}" readonly class="min-h-11 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300" />
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                            <div>
                                <label for="adjustment-direction" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-zinc-300">Movimiento</label>
                                <select id="adjustment-direction" wire:model.live="direction" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus-visible:outline-2 focus-visible:outline-emerald-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                                    @foreach ($directionOptions as $value => $label)
                                        <option wire:key="direction-{{ $value }}" value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('direction') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="adjustment-type" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-zinc-300">Tipo de ajuste</label>
                                <select id="adjustment-type" wire:key="adjustment-type-{{ $direction }}" wire:model.live="adjustmentType" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus-visible:outline-2 focus-visible:outline-emerald-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                                    @foreach ($typeOptions as $value => $label)
                                        <option wire:key="type-{{ $value }}" value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('adjustmentType') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <label for="adjustment-reason" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-zinc-300">Motivo</label>
                            <textarea id="adjustment-reason" wire:model="reason" rows="2" maxlength="255" placeholder="Describe la causa del ajuste" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:outline-2 focus-visible:outline-emerald-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white" aria-describedby="adjustment-reason-help adjustment-reason-error"></textarea>
                            <p id="adjustment-reason-help" class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Quedará visible en el kardex. {{ mb_strlen($reason) }}/255</p>
                            @error('reason') <p id="adjustment-reason-error" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                <div class="border-t border-slate-200 p-4 dark:border-zinc-800">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-950 dark:text-white">Productos seleccionados</h2>
                        <span class="text-xs text-slate-500 dark:text-zinc-400">{{ count($lines) }} {{ count($lines) === 1 ? 'producto' : 'productos' }}</span>
                    </div>

                    <div class="space-y-3">
                        @forelse ($lines as $index => $line)
                            @php
                                $before = (float) ($line['quantity_before'] ?? 0);
                                $after = is_numeric($line['quantity_after'] ?? null) ? (float) $line['quantity_after'] : 0;
                                $difference = round($after - $before, 3);
                                $differenceClass = $difference > 0 ? 'text-emerald-700 dark:text-emerald-400' : ($difference < 0 ? 'text-rose-700 dark:text-rose-400' : 'text-slate-500 dark:text-zinc-400');
                            @endphp
                            <div wire:key="adjustment-line-{{ $line['product_id'] }}" class="rounded-xl border border-slate-200 p-3 dark:border-zinc-700">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-950 dark:text-white">{{ $line['name'] }}</p>
                                        <p class="mt-0.5 font-mono text-xs text-slate-500 dark:text-zinc-400">{{ $line['sku'] ?? '#'.$line['product_id'] }}</p>
                                    </div>
                                    <button type="button" wire:click="removeLine({{ $index }})" aria-label="Quitar {{ $line['name'] }}" class="flex min-h-10 min-w-10 cursor-pointer items-center justify-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-rose-600 dark:hover:bg-rose-950/30 dark:hover:text-rose-400">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                                    </button>
                                </div>
                                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
                                    <div>
                                        <span class="block text-xs font-medium text-slate-500 dark:text-zinc-400">Actual</span>
                                        <span class="mt-1 block text-sm font-semibold tabular-nums text-slate-900 dark:text-zinc-200">{{ number_format($before, 3) }}</span>
                                    </div>
                                    <div>
                                        <label for="adjustment-after-{{ $index }}" class="block text-xs font-medium text-slate-600 dark:text-zinc-400">Nueva cantidad</label>
                                        <input id="adjustment-after-{{ $index }}" type="number" min="0" step="0.001" wire:model.live.debounce.300ms="lines.{{ $index }}.quantity_after" class="mt-1 min-h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-right text-sm font-semibold tabular-nums text-slate-950 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white" aria-describedby="adjustment-line-error-{{ $index }}" />
                                    </div>
                                    <div class="text-right">
                                        <span class="block text-xs font-medium text-slate-500 dark:text-zinc-400">Diferencia</span>
                                        <span class="mt-1 block text-sm font-bold tabular-nums {{ $differenceClass }}">{{ $difference > 0 ? '+' : '' }}{{ number_format($difference, 3) }}</span>
                                        <span class="block text-xs text-slate-400">${{ number_format(abs($difference * (float) $line['unit_cost']), 2) }}</span>
                                    </div>
                                </div>
                                @error("lines.$index.quantity_after") <p id="adjustment-line-error-{{ $index }}" class="mt-2 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-300 px-5 py-10 text-center dark:border-zinc-700">
                                <p class="text-sm font-medium text-slate-700 dark:text-zinc-300">Aún no agregas productos</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-zinc-500">Selecciona productos del catálogo para capturar el ajuste.</p>
                            </div>
                        @endforelse
                    </div>
                    @error('lines') <p class="mt-2 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
                    <div class="border-t border-slate-200 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800/70">
                        <h2 class="text-sm font-semibold text-slate-950 dark:text-white">Resumen del ajuste</h2>
                    </div>
                    <dl class="space-y-3 p-4 text-sm" aria-live="polite">
                        <div class="flex items-center justify-between"><dt class="text-slate-600 dark:text-zinc-400">Productos</dt><dd class="font-semibold tabular-nums text-slate-950 dark:text-white">{{ $summary['products'] }}</dd></div>
                        <div class="flex items-center justify-between"><dt class="text-slate-600 dark:text-zinc-400">Entradas</dt><dd class="font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">+{{ number_format($summary['entries'], 3) }}</dd></div>
                        <div class="flex items-center justify-between"><dt class="text-slate-600 dark:text-zinc-400">Salidas</dt><dd class="font-semibold tabular-nums text-rose-700 dark:text-rose-400">-{{ number_format($summary['exits'], 3) }}</dd></div>
                        <div class="flex items-center justify-between border-t border-slate-200 pt-3 dark:border-zinc-700"><dt class="font-medium text-slate-700 dark:text-zinc-300">Impacto valuado</dt><dd class="text-lg font-bold tabular-nums text-slate-950 dark:text-white">${{ number_format($summary['impact'], 2) }}</dd></div>
                    </dl>
                    <div class="space-y-2 border-t border-slate-200 bg-slate-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-800/60">
                        <button type="submit" wire:loading.attr="disabled" wire:target="save,saveAndApply" class="inline-flex min-h-11 w-full cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:cursor-not-allowed disabled:opacity-60 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white dark:hover:bg-zinc-800"><span wire:loading.remove wire:target="save">Guardar como pendiente</span><span wire:loading wire:target="save">Guardando...</span></button>
                        <button type="button" wire:click="saveAndApply" wire:loading.attr="disabled" wire:target="save,saveAndApply" wire:confirm="¿Guardar, autorizar y aplicar este ajuste ahora?" class="inline-flex min-h-11 w-full cursor-pointer items-center justify-center rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:cursor-not-allowed disabled:opacity-60"><span wire:loading.remove wire:target="saveAndApply">Autorizar y aplicar</span><span wire:loading wire:target="saveAndApply">Aplicando...</span></button>
                        <p class="pt-1 text-xs leading-5 text-slate-500 dark:text-zinc-400">La autorización actualizará el saldo físico y creará un movimiento por producto en el kardex.</p>
                    </div>
                </div>
            </aside>
        </div>
    </form>
</div>
