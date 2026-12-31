<?php

namespace App\Livewire\Modules\Employers\Roles;

use App\Support\PermissionModules;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Throwable;

class Index extends Component
{
    public ?Role $roleBeingEdited = null;

    public string $name = '';

    /** @var array<int, string> */
    public array $selected = [];

    public bool $modalForm = false;

    public function create(): void
    {
        abort_unless(auth()->user()?->can('roles.create'), 403);
        $this->resetForm();
        $this->modalForm = true;
    }

    #[On('edit-role')]
    public function edit(int|string $rowId): void
    {
        abort_unless(auth()->user()?->can('roles.update'), 403);
        $role = Role::where('guard_name', 'web')->findOrFail($rowId);
        $this->guardRole($role);

        $this->resetForm();
        $this->roleBeingEdited = $role;
        $this->name = $role->name;
        $this->selected = $role->permissions->pluck('name')->all();
        $this->modalForm = true;
    }

    public function updatedSelected(): void
    {
        $this->selected = PermissionModules::withRequiredViews($this->selected);
    }

    public function submit(): void
    {
        $role = $this->roleBeingEdited;
        abort_unless(auth()->user()?->can($role ? 'roles.update' : 'roles.create'), 403);

        if ($role) {
            $this->guardRole($role);
        }

        $this->name = trim($this->name);
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role?->id)],
            'selected' => ['array'],
            'selected.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ], [
            'name.unique' => 'Ya existe un rol con ese nombre.',
            'selected.*.exists' => 'Uno de los permisos seleccionados no existe.',
        ]);

        try {
            DB::transaction(function () use ($validated, $role): void {
                $saved = $role ?? Role::create(['name' => $validated['name'], 'guard_name' => 'web']);
                $saved->update(['name' => $validated['name']]);
                $saved->syncPermissions(PermissionModules::withRequiredViews($validated['selected']));
            });

            Flux::toast(heading: $role ? 'Rol editado' : 'Rol creado', text: 'El rol se ha guardado correctamente.', variant: 'success');
            $this->closeModal();
            $this->dispatch('pg:eventRefresh-roleTable');
        } catch (Throwable $exception) {
            report($exception);
            Flux::toast(heading: 'Ocurrió un error', text: 'No se pudo guardar el rol.', variant: 'warning');
        }
    }

    public function closeModal(): void
    {
        $this->resetForm();
        $this->modalForm = false;
    }

    #[On('delete-role')]
    public function delete(int|string $rowId): void
    {
        abort_unless(auth()->user()?->can('roles.delete'), 403);
        $role = Role::where('guard_name', 'web')->findOrFail($rowId);
        $this->guardRole($role);

        if ($role->users()->exists()) {
            Flux::toast(heading: 'No se puede eliminar', text: 'El rol tiene empleados asignados.', variant: 'warning');

            return;
        }

        $role->delete();
        Flux::toast(heading: 'Rol eliminado', text: 'El rol se ha eliminado correctamente.', variant: 'success');
        $this->dispatch('pg:eventRefresh-roleTable');
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('roles.view'), 403);

        return view('livewire.modules.employers.roles.index', [
            'modules' => PermissionModules::grouped(),
        ]);
    }

    /** El rol Administrador es intocable y nadie (salvo un administrador) modifica su propio rol. */
    private function guardRole(Role $role): void
    {
        $user = auth()->user();

        abort_if($role->name === 'Administrador', 403, 'El rol Administrador no se puede modificar.');
        abort_if(! $user->hasRole('Administrador') && $user->hasRole($role), 403, 'No puedes modificar tu propio rol.');
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'selected', 'roleBeingEdited']);
        $this->resetValidation();
    }
}
