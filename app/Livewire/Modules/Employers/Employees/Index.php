<?php

namespace App\Livewire\Modules\Employers\Employees;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\TypeUser;
use App\Models\User;
use App\Models\Warehouse;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Throwable;

class Index extends Component
{
    use PasswordValidationRules, ProfileValidationRules;

    public ?User $employeeBeingEdited = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public int|string|null $warehouseId = null;

    public ?string $roleName = null;

    public bool $status = true;

    public bool $modalForm = false;

    public function create(): void
    {
        abort_unless(auth()->user()?->can('employees.create'), 403);
        $this->resetForm();
        $this->modalForm = true;
    }

    #[On('edit-employee')]
    public function edit(int|string $rowId): void
    {
        abort_unless(auth()->user()?->can('employees.update'), 403);
        $employee = User::findOrFail($rowId);
        $this->guardEmployee($employee);

        $this->resetForm();
        $this->employeeBeingEdited = $employee;
        $this->name = $employee->name;
        $this->email = $employee->email;
        $this->warehouseId = $employee->warehouse_id;
        $this->roleName = $employee->roles->first()?->name;
        $this->status = (bool) $employee->status;
        $this->modalForm = true;
    }

    public function submit(): void
    {
        $employee = $this->employeeBeingEdited;
        abort_unless(auth()->user()?->can($employee ? 'employees.update' : 'employees.create'), 403);

        if ($employee) {
            $this->guardEmployee($employee);
        }

        $this->email = Str::lower(trim($this->email));
        $validated = $this->validate([
            ...$this->profileRules($employee?->id),
            'password' => $employee ? ['nullable', 'string', Password::default(), 'confirmed'] : $this->passwordRules(),
            'warehouseId' => ['required', 'integer', 'exists:warehouses,id'],
            'roleName' => ['required', 'string', Rule::in($this->assignableRoles())],
            'status' => ['boolean'],
        ], [], [
            'name' => 'nombre', 'email' => 'correo', 'password' => 'contraseña',
            'warehouseId' => 'almacén', 'roleName' => 'rol',
        ]);

        if ($employee?->is(auth()->user()) && (! $validated['status'] || ! $employee->hasRole($validated['roleName']))) {
            $this->addError('roleName', 'No puedes cambiar tu propio rol ni desactivarte.');

            return;
        }

        try {
            DB::transaction(function () use ($validated, $employee): void {
                $saved = $employee ?? new User;
                $saved->fill([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'warehouse_id' => $validated['warehouseId'],
                    'status' => $validated['status'],
                    // El seeder da el rol Administrador a este tipo de usuario: deben coincidir.
                    'type_user_id' => TypeUser::firstOrCreate(['name' => $validated['roleName'] === 'Administrador' ? 'Administrador' : 'Operador'])->id,
                ]);

                if (filled($validated['password'])) {
                    $saved->password = $validated['password'];
                }

                if (! $saved->exists) {
                    // Alta hecha por un administrador: no requiere verificar el correo.
                    $saved->forceFill(['email_verified_at' => now()]);
                }

                $saved->save();
                $saved->syncRoles([$validated['roleName']]);
            });

            Flux::toast(heading: $employee ? 'Empleado editado' : 'Empleado creado', text: 'El empleado se ha guardado correctamente.', variant: 'success');
            $this->closeModal();
            $this->dispatch('pg:eventRefresh-employeeTable');
        } catch (Throwable $exception) {
            report($exception);
            Flux::toast(heading: 'Ocurrió un error', text: 'No se pudo guardar el empleado.', variant: 'warning');
        }
    }

    public function closeModal(): void
    {
        $this->resetForm();
        $this->modalForm = false;
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('employees.view'), 403);

        return view('livewire.modules.employers.employees.index', [
            'roles' => $this->assignableRoles(),
            'warehouses' => Warehouse::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** @return array<int, string> */
    private function assignableRoles(): array
    {
        return Role::query()->where('guard_name', 'web')
            ->when(! auth()->user()->hasRole('Administrador'), fn ($query) => $query->where('name', '!=', 'Administrador'))
            ->orderBy('name')->pluck('name')->all();
    }

    private function guardEmployee(User $employee): void
    {
        abort_if($employee->hasRole('Administrador') && ! auth()->user()->hasRole('Administrador'), 403, 'Solo un administrador puede editar a otro.');
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'email', 'password', 'password_confirmation', 'warehouseId', 'roleName', 'status', 'employeeBeingEdited']);
        $this->resetValidation();
    }
}
