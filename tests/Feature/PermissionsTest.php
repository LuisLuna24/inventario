<?php

use App\Livewire\Modules\catalogs\Categories\Index as CategoryIndex;
use App\Livewire\Modules\Employers\Employees\Index as EmployeeIndex;
use App\Livewire\Modules\Employers\Roles\Index as RoleIndex;
use App\Livewire\Tables\Employers\EmployeeTable;
use App\Livewire\Tables\Employers\RoleTable;
use App\Models\CashRegister;
use App\Models\TypeUser;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Cash\AuthorizeCashMovement;
use App\Services\Cash\OpenCashSession;
use App\Services\Cash\RecordManualCashMovement;
use Database\Seeders\PermissionsSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(fn () => $this->seed(PermissionsSeeder::class));

function userWith(string ...$permissions): User
{
    return User::factory()->create()->givePermissionTo($permissions);
}

function adminUser(): User
{
    return User::factory()->create()->assignRole('Administrador');
}

test('the seeder can run twice and keeps customized roles', function () {
    $count = Permission::count();
    Role::findByName('Encargado')->syncPermissions([]);

    $this->seed(PermissionsSeeder::class);

    expect(Permission::count())->toBe($count)
        ->and(Role::count())->toBe(2)
        ->and(Role::findByName('Administrador')->permissions)->toHaveCount($count)
        ->and(Role::findByName('Encargado')->permissions)->toBeEmpty();
});

test('saving a role adds the view permission of every module it touches', function () {
    Livewire::actingAs(adminUser())->test(RoleIndex::class)
        ->call('create')
        ->set('name', 'Vendedor')
        ->set('selected', ['sales.create', 'cash.movements.create'])
        ->assertSet('selected', ['sales.create', 'cash.movements.create', 'sales.view', 'cash.sessions.view'])
        ->set('selected', ['sales.create'])
        ->assertSet('selected', ['sales.create', 'sales.view'])
        ->call('submit')
        ->assertHasNoErrors();

    expect(Role::findByName('Vendedor')->permissions->pluck('name')->all())
        ->toEqualCanonicalizing(['sales.create', 'sales.view']);
});

test('a role only accepts permissions that exist', function () {
    Livewire::actingAs(adminUser())->test(RoleIndex::class)
        ->set('name', 'Falso')
        ->set('selected', ['sales.destroy-everything'])
        ->call('submit')
        ->assertHasErrors('selected.0');

    expect(Role::where('name', 'Falso')->exists())->toBeFalse();
});

test('the administrator role is protected', function () {
    Livewire::actingAs(adminUser())->test(RoleIndex::class)
        ->call('delete', Role::findByName('Administrador')->id)
        ->assertForbidden();
});

test('role and employee screens render their modals and tables', function () {
    $this->actingAs(adminUser());

    Livewire::test(RoleIndex::class)->call('edit', Role::findByName('Encargado')->id)->assertOk()->assertSee('Autorizar movimientos');
    Livewire::test(EmployeeIndex::class)->call('create')->assertOk()->assertSee('Encargado');
    Livewire::test(RoleTable::class)->assertSee('Encargado');
    Livewire::test(EmployeeTable::class)->assertSee(auth()->user()->email);
});

test('an employee is created verified with its role', function () {
    Warehouse::create(['name' => 'Central', 'location' => 'Centro']);

    Livewire::actingAs(adminUser())->test(EmployeeIndex::class)
        ->call('create')
        ->set('name', 'Ana')
        ->set('email', 'ana@example.com')
        ->set('password', 'secret-password-1A!')
        ->set('password_confirmation', 'secret-password-1A!')
        ->set('warehouseId', Warehouse::first()->id)
        ->set('roleName', 'Encargado')
        ->call('submit')
        ->assertHasNoErrors();

    $employee = User::where('email', 'ana@example.com')->firstOrFail();

    expect($employee->hasRole('Encargado'))->toBeTrue()
        ->and($employee->email_verified_at)->not->toBeNull()
        ->and($employee->typeUser->name)->toBe('Operador');
});

test('a non administrator cannot assign or edit administrators', function () {
    $manager = userWith('employees.view', 'employees.create', 'employees.update');

    Livewire::actingAs($manager)->test(EmployeeIndex::class)
        ->set('roleName', 'Administrador')
        ->call('submit')
        ->assertHasErrors('roleName')
        ->call('edit', adminUser()->id)
        ->assertForbidden();
});

test('routes and livewire actions reject users without permission', function () {
    $user = User::factory()->create();

    foreach (['categories.index', 'employees.index', 'roles.index', 'sales.create', 'purchases.index'] as $route) {
        $this->actingAs($user)->get(route($route))->assertForbidden();
    }

    Livewire::actingAs($user)->test(CategoryIndex::class)->call('create')->assertForbidden();
});

test('the sidebar only links to modules the user can view', function () {
    $this->actingAs(userWith('categories.view'))->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('categories.index'))
        ->assertDontSee(route('products.index'))
        ->assertDontSee(route('sales.index'))
        ->assertDontSee(route('roles.index'))
        ->assertDontSee(route('sales.create'));
});

test('every module page renders for the administrator', function () {
    TypeUser::firstOrCreate(['name' => 'Operador']);
    $admin = adminUser();
    $admin->update(['warehouse_id' => Warehouse::create(['name' => 'Central', 'location' => 'Centro'])->id]);

    foreach (['categories', 'products', 'warehouses', 'methods', 'identities', 'customers', 'suppliers', 'purchases', 'inventory-adjustments', 'quotes', 'sales', 'employees', 'roles'] as $module) {
        $this->actingAs($admin)->get(route("$module.index"))->assertOk();
    }
});

test('a deactivated employee is signed out', function () {
    $user = User::factory()->create();
    $user->update(['status' => false]);

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('editing an employee without a password keeps it and changes role and warehouse', function () {
    $first = Warehouse::create(['name' => 'Central', 'location' => 'Centro']);
    $second = Warehouse::create(['name' => 'Norte', 'location' => 'Norte']);
    $employee = User::factory()->create(['warehouse_id' => $first->id])->assignRole('Encargado');
    $hash = $employee->password;
    Role::create(['name' => 'Vendedor']);

    Livewire::actingAs(adminUser())->test(EmployeeIndex::class)
        ->call('edit', $employee->id)
        ->set('roleName', 'Vendedor')
        ->set('warehouseId', $second->id)
        ->call('submit')
        ->assertHasNoErrors();

    $employee->refresh();

    expect($employee->password)->toBe($hash)
        ->and($employee->warehouse_id)->toBe($second->id)
        ->and($employee->getRoleNames()->all())->toBe(['Vendedor']);
});

test('the permission, not the role name, authorizes cash movements up to the limit', function () {
    $warehouse = Warehouse::create(['name' => 'Central', 'location' => 'Centro']);
    $register = CashRegister::create(['warehouse_id' => $warehouse->id, 'name' => 'Caja', 'code' => 'C1']);
    $cashier = userWith('cash.sessions.open', 'cash.movements.create');
    $cashier->update(['warehouse_id' => $warehouse->id]);
    $register->assignedUsers()->attach($cashier->id, ['assigned_from' => now(), 'is_active' => true]);
    Role::create(['name' => 'Supervisor'])->givePermissionTo('cash.movements.authorize');
    $supervisor = User::factory()->create(['warehouse_id' => $warehouse->id])->assignRole('Supervisor');

    $session = app(OpenCashSession::class)->handle($register->id, $cashier, [500 => 10]);
    $record = fn (int $amount) => app(RecordManualCashMovement::class)->handle($session->id, $cashier, 'out', $amount, 'Retiro de prueba', 'withdrawal');
    $authorize = app(AuthorizeCashMovement::class);

    expect($authorize->handle($record(1000)->id, $supervisor, true)->approval_status)->toBe('approved')
        ->and(fn () => $authorize->handle($record(1001)->id, $supervisor, true))->toThrow(DomainException::class);
});
