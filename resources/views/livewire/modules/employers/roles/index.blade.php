@use('App\Support\PermissionModules')

<div>
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">{{ __('Roles') }}</h1>
        @can('roles.create')
            <x-w-button label="Nuevo rol" icon="plus" primary wire:click="create" />
        @endcan
    </div>

    <livewire:tables.employers.role-table />

    <x-w-modal-card :title="$roleBeingEdited ? __('Editar rol') : __('Nuevo rol')" wire:model="modalForm" max-width="3xl">
        <div class="flex flex-col gap-y-4">
            <x-w-input label="Nombre" wire:model="name" required />

            @error('selected.*')
                <p class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
            @enderror

            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($modules as $module => $permissions)
                    @php($locked = $permissions->reject(fn ($name) => str_ends_with($name, '.view'))->intersect($selected)->isNotEmpty())
                    <fieldset wire:key="module-{{ $module }}"
                        class="rounded-xl border border-slate-200 p-4 dark:border-zinc-700">
                        <legend class="px-1 text-sm font-semibold text-slate-950 dark:text-white">
                            {{ PermissionModules::moduleLabel($module) }}
                        </legend>
                        <div class="flex flex-col gap-y-2">
                            @foreach ($permissions as $permission)
                                <x-w-checkbox wire:key="permission-{{ $permission }}" id="permission-{{ $permission }}"
                                    :label="PermissionModules::actionLabel($permission)" :value="$permission"
                                    wire:model.live="selected" :disabled="$locked && str_ends_with($permission, '.view')" />
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
        </div>

        <x-slot name="footer" class="flex justify-end gap-x-4">
            <x-w-button flat label="Cancelar" wire:click="closeModal" />
            <x-w-button primary label="Guardar" wire:click="submit" />
        </x-slot>
    </x-w-modal-card>
</div>
