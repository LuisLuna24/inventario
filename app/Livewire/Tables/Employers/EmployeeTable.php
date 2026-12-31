<?php

namespace App\Livewire\Tables\Employers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

final class EmployeeTable extends PowerGridComponent
{
    public string $tableName = 'employeeTable';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public function setUp(): array
    {
        return [
            'header' => PowerGrid::header()->showSearchInput(),
            'footer' => PowerGrid::footer()->showPerPage()->showRecordCount(),
        ];
    }

    /** @return Builder<User> */
    public function datasource(): Builder
    {
        abort_unless(auth()->user()?->can('employees.view'), 403);

        return User::query()->with(['roles', 'warehouse']);
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('name')
            ->add('email')
            ->add('role_name', fn (User $user) => e($user->roles->pluck('name')->join(', ') ?: 'Sin rol'))
            ->add('warehouse_name', fn (User $user) => e($user->warehouse?->name ?? 'Sin almacén'))
            ->add('status_label', fn (User $user) => $user->status ? 'Activo' : 'Inactivo');
    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')->sortable(),
            Column::make('Nombre', 'name')->sortable()->searchable(),
            Column::make('Correo', 'email')->sortable()->searchable(),
            Column::make('Rol', 'role_name'),
            Column::make('Almacén', 'warehouse_name'),
            Column::make('Estatus', 'status_label', 'status')->sortable(),
            Column::action('Acciones'),
        ];
    }

    public function edit(int|string $rowId): void
    {
        $this->dispatch('edit-employee', rowId: $rowId);
    }

    /** @return array<int, Button> */
    public function actions(User $row): array
    {
        return [
            Button::add('actions')->view('livewire.modules.employers.employees.components.actions'),
        ];
    }
}
