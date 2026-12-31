<x-card>
    @php($cardClass = 'border border-gray-200 bg-white! dark:border-gray-700 dark:bg-gray-900!')

    <div class="flex flex-col gap-4 mb-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-950 dark:text-white">
                {{ $product ? __('Editar producto') : __('Nuevo producto') }}
            </h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Completa la información comercial y de inventario. Los costos y el precio final se calculan
                automáticamente.
            </p>
        </div>

        <x-w-button label="Volver al catálogo" icon="arrow-left" flat :href="route('products.index')" wire:navigate />
    </div>

    <form wire:submit="submit" class="space-y-6">
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="min-w-0 space-y-6">
                <x-w-card :class="$cardClass">
                    <x-slot name="header" class="px-2 pt-4 md:px-4">
                        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">Datos generales</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Para identificarlo y localizarlo
                            rápidamente.</p>
                    </x-slot>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <x-w-input label="Nombre" wire:model="name" required />
                        </div>
                        <x-w-input label="SKU" wire:model="sku" />
                        <x-w-input label="Código de barras" wire:model="barcode" />
                        <x-w-select label="Categoría" wire:model.live="categoryId" option-label="name"
                            option-value="id" :async-data="route('api.catalogs.categories')"
                            placeholder="Selecciona una categoría" searchable required />
                        <x-w-select label="Proveedor" wire:model="supplierId" option-label="name" option-value="id"
                            :async-data="route('api.catalogs.suppliers')" placeholder="Selecciona un proveedor"
                            searchable required />
                        <div class="md:col-span-2">
                            <x-w-textarea label="Descripción" wire:model="description" rows="4" />
                        </div>
                    </div>
                </x-w-card>

                <x-w-card :class="$cardClass">
                    <x-slot name="header" class="px-2 pt-4 md:px-4">
                        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">Costos</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Si compras por paquete, captura su
                            costo y unidades; el costo unitario se calcula solo.</p>
                    </x-slot>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                        <x-w-input label="Costo por paquete" wire:model.live.debounce.300ms="costPackage"
                            type="number" min="0" step="0.01" inputmode="decimal" prefix="$"
                            description="Opcional." />
                        <x-w-number label="Unidades por paquete" wire:model.live.debounce.300ms="unitsPackage"
                            min="1" step="1" />
                        <x-w-input label="Costo unitario" wire:model.live.debounce.300ms="cost" type="number"
                            min="0" step="0.01" inputmode="decimal" prefix="$" required />
                    </div>
                </x-w-card>

                <x-w-card :class="$cardClass">
                    <x-slot name="header" class="px-2 pt-4 md:px-4">
                        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">IVA y margen</h2>
                    </x-slot>

                    <div class="grid grid-cols-1 items-center gap-5 md:grid-cols-2">
                        <x-w-toggle label="Aplicar IVA del 16% al costo" wire:model.live="applyIva" />
                        <x-w-input label="Margen sobre venta" wire:model.live.debounce.300ms="porcent" type="number"
                            min="0" max="99" step="1" suffix="%" required disabled
                            description="Lo define la categoría seleccionada." />
                    </div>
                </x-w-card>
            </div>

            <aside class="xl:sticky xl:top-4 xl:self-start" aria-label="Cálculo del precio">
                <x-w-card :class="$cardClass">
                    <x-slot name="header" class="px-2 pt-4 md:px-4">
                        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">Cálculo del precio</h2>
                    </x-slot>

                    <dl class="space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-600 dark:text-gray-400">Costo unitario</dt>
                            <dd class="font-medium tabular-nums text-gray-950 dark:text-white">
                                ${{ number_format((float) $cost, 2) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-600 dark:text-gray-400">IVA</dt>
                            <dd class="font-medium tabular-nums text-gray-950 dark:text-white">
                                {{ $applyIva ? '+ 16%' : 'No aplica' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-600 dark:text-gray-400">
                                {{ $applyIva ? 'Costo con IVA' : 'Costo registrado' }}</dt>
                            <dd class="font-medium tabular-nums text-gray-950 dark:text-white">
                                ${{ number_format((float) $costIva, 2) }}</dd>
                        </div>
                        @error('costIva')
                            <p class="text-sm text-negative-600" role="alert">{{ $message }}</p>
                        @enderror
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-600 dark:text-gray-400">Margen sobre venta</dt>
                            <dd class="font-medium tabular-nums text-gray-950 dark:text-white">
                                {{ (int) $porcent }}%</dd>
                        </div>
                    </dl>

                    <div
                        class="mt-5 rounded-xl border-2 border-primary-500 p-4 [&_input]:text-3xl [&_input]:font-bold [&_input]:tabular-nums dark:[&_input]:text-white">
                        <x-w-input label="Precio final" wire:model.blur="price" type="number" min="0"
                            step="0.01" inputmode="decimal" prefix="$" required />
                    </div>

                    <p class="mt-4 text-xs leading-5 text-gray-500 dark:text-gray-400">
                        Precio = {{ $applyIva ? 'costo con IVA' : 'costo registrado' }} ÷ (1 − margen). Puedes
                        ajustarlo a mano; se vuelve a calcular si cambias un costo, el IVA o la categoría.
                    </p>
                </x-w-card>
            </aside>
        </div>

        <x-w-card :class="$cardClass">
            <x-slot name="header" class="px-2 pt-4 md:px-4">
                <h2 class="text-lg font-semibold text-gray-950 dark:text-white">Inventario y reglas comerciales</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Define el nivel mínimo y las operaciones
                    permitidas para este producto.</p>
            </x-slot>

            <div class="grid grid-cols-1 items-center gap-5 md:grid-cols-2 lg:grid-cols-4">
                <x-w-input label="Stock mínimo" wire:model="minStock" type="number" min="0" step="0.001"
                    inputmode="decimal" required />
                <x-w-toggle label="Permitir apartado" wire:model="isLayawayAllowed" />
                <x-w-toggle label="Permitir devolución" wire:model="isReturnable" />
                <x-w-toggle label="Producto activo" wire:model="isActive" />
            </div>
        </x-w-card>

        <div
            class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-5 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-end">
            <x-w-button label="Cancelar" flat :href="route('products.index')" wire:navigate />
            <x-w-button label="Guardar producto" icon="check" primary type="submit" spinner="submit"
                wire:loading.attr="disabled" wire:target="submit" />
            @if ($errors->any())
                <p class="text-sm font-medium text-negative-600 sm:order-first sm:mr-auto" role="alert">
                    No se guardó: revisa los campos marcados en rojo.
                </p>
            @endif
        </div>
    </form>
</x-card>
