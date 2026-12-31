<?php

namespace App\Livewire\Tables\Employers;

use Illuminate\Database\Eloquent\Builder;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;
use Spatie\Permission\Models\Role;

final class RoleTable extends PowerGridComponent
{
    public string $tableName = 'roleTable';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public function setUp(): array
    {
        return [
            'header' => PowerGrid::header()->showSearchInput(),
            'footer' => PowerGrid::footer()->showPerPage()->showRecordCount(),
        ];
    }

    /** @return Builder<Role> */
    public function datasource(): Builder
    {
        abort_unless(auth()->user()?->can('roles.view'), 403);

        return Role::query()->where('guard_name', 'web')->withCount(['permissions', 'users']);
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('name')
            ->add('permissions_count')
            ->add('users_count');
    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')->sortable(),
            Column::make('Nombre', 'name')->sortable()->searchable(),
            Column::make('Permisos', 'permissions_count')->sortable(),
            Column::make('Empleados', 'users_count')->sortable(),
            Column::action('Acciones'),
        ];
    }

    public function edit(int|string $rowId): void
    {
        $this->dispatch('edit-role', rowId: $rowId);
    }

    public function delete(int|string $rowId): void
    {
        $this->dispatch('delete-role', rowId: $rowId);
    }

    /** @return array<int, Button> */
    public function actions(Role $row): array
    {
        return [
            Button::add('actions')->view('livewire.modules.employers.roles.components.actions'),
        ];
    }
}
