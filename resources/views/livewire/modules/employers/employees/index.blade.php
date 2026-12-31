<div>
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">{{ __('Empleados') }}</h1>
        @can('employees.create')
            <x-w-button label="Nuevo empleado" icon="plus" primary wire:click="create" />
        @endcan
    </div>

    <livewire:tables.employers.employee-table />

    <x-w-modal-card :title="$employeeBeingEdited ? __('Editar empleado') : __('Nuevo empleado')" wire:model="modalForm">
        <div class="flex flex-col gap-y-4">
            <x-w-input label="Nombre" wire:model="name" required />
            <x-w-input type="email" label="Correo" wire:model="email" required />
            <x-w-password label="Contraseña" wire:model="password" autocomplete="new-password"
                :description="$employeeBeingEdited ? 'Déjala vacía para conservar la actual.' : null" />
            <x-w-password label="Confirmar contraseña" wire:model="password_confirmation" autocomplete="new-password" />
            <x-w-native-select label="Rol" wire:model="roleName">
                <option value="">Selecciona un rol</option>
                @foreach ($roles as $role)
                    <option value="{{ $role }}">{{ $role }}</option>
                @endforeach
            </x-w-native-select>
            <x-w-native-select label="Almacén" wire:model="warehouseId">
                <option value="">Selecciona un almacén</option>
                @foreach ($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                @endforeach
            </x-w-native-select>
            <x-w-toggle label="Activo" wire:model="status" />
        </div>

        <x-slot name="footer" class="flex justify-end gap-x-4">
            <x-w-button flat label="Cancelar" wire:click="closeModal" />
            <x-w-button primary label="Guardar" wire:click="submit" />
        </x-slot>
    </x-w-modal-card>
</div>
