<?php

use App\Livewire\Modules\CashRegisters\Sessions;
use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Cash\AuthorizeCashMovement;
use App\Services\Cash\CashSessionSummary;
use App\Services\Cash\CloseCashSession;
use App\Services\Cash\OpenCashSession;
use App\Services\Cash\RecordManualCashMovement;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function cashFixture(): array
{
    $warehouse = Warehouse::create(['name' => fake()->unique()->word()]);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $register = CashRegister::create(['warehouse_id' => $warehouse->id, 'name' => 'Caja', 'code' => fake()->unique()->numerify('####')]);
    $register->assignedUsers()->attach($user->id, ['assigned_from' => now(), 'is_active' => true]);
    foreach (['cash.sessions.open', 'cash.sessions.close', 'cash.movements.create'] as $permission) {
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);
    }

    return [$register, $user];
}

test('multiple shifts can close on the same day but never overlap', function () {
    [$register, $user] = cashFixture();
    $open = app(OpenCashSession::class);
    $first = $open->handle($register->id, $user, [100 => 1]);

    expect(fn () => $open->handle($register->id, $user, [100 => 1]))->toThrow(DomainException::class);
    app(CloseCashSession::class)->handle($first->id, $user, [100 => 1]);
    $second = $open->handle($register->id, $user, [50 => 1]);

    expect($second->business_date->toDateString())->toBe($first->business_date->toDateString())
        ->and(CashSession::count())->toBe(2);
});

test('pending movements do not affect expected cash and block closing', function () {
    [$register, $user] = cashFixture();
    $session = app(OpenCashSession::class)->handle($register->id, $user, [100 => 1]);
    $movement = app(RecordManualCashMovement::class)->handle($session->id, $user, 'out', 30, 'Retiro de prueba', 'withdrawal');

    expect(app(CashSessionSummary::class)->expected($session))->toBe(100.0);
    expect(fn () => app(CloseCashSession::class)->handle($session->id, $user, [50 => 2]))->toThrow(DomainException::class);

    $approver = User::factory()->create(['warehouse_id' => $register->warehouse_id]);
    expect(fn () => app(AuthorizeCashMovement::class)->handle($movement->id, $user, true))->toThrow(DomainException::class);
    Permission::findOrCreate('cash.movements.authorize', 'web');
    $approver->givePermissionTo('cash.movements.authorize');
    Role::findOrCreate('Encargado', 'web');
    $approver->assignRole('Encargado');
    app(AuthorizeCashMovement::class)->handle($movement->id, $approver, true);
    expect(app(CashSessionSummary::class)->expected($session))->toBe(70.0);
    $closed = app(CloseCashSession::class)->handle($session->id, $user, [50 => 2], 'Sobrante de prueba');
    expect($closed->counted_cash)->toBe('100.00')
        ->and($closed->cash_difference)->toBe('30.00')
        ->and($closed->cashCounts)->toHaveCount(2);
    expect(fn () => app(RecordManualCashMovement::class)->handle($session->id, $user, 'in', 10, 'Tardío', 'deposit'))->toThrow(DomainException::class);
});

test('cash operations are scoped to the users warehouse', function () {
    [$register] = cashFixture();
    $other = User::factory()->create(['warehouse_id' => Warehouse::create(['name' => 'Otro'])->id]);
    expect(fn () => app(OpenCashSession::class)->handle($register->id, $other, [1 => 1]))->toThrow(ModelNotFoundException::class);
});

test('cash screens enforce view permission and warehouse ownership', function () {
    [$register, $user] = cashFixture();
    $this->actingAs($user)->get(route('cash-registers.show', $register))->assertForbidden();
    Permission::findOrCreate('cash.sessions.view', 'web');
    $user->givePermissionTo('cash.sessions.view');
    $this->actingAs($user)->get(route('cash-registers.show', $register))->assertOk()->assertSee('Turnos de');
    $other = User::factory()->create(['warehouse_id' => Warehouse::create(['name' => 'Lejano'])->id]);
    $other->givePermissionTo('cash.sessions.view');
    $this->actingAs($other)->get(route('cash-registers.show', $register))->assertNotFound();
});

test('closed shift has a printable receipt scoped to its warehouse', function () {
    [$register, $user] = cashFixture();
    Permission::findOrCreate('cash.sessions.view', 'web');
    $user->givePermissionTo('cash.sessions.view');
    $session = app(OpenCashSession::class)->handle($register->id, $user, [100 => 1]);
    $this->actingAs($user)->get(route('cash-registers.sessions.print', [$register, $session]))->assertNotFound();
    app(CloseCashSession::class)->handle($session->id, $user, [100 => 1]);
    $this->actingAs($user)->get(route('cash-registers.sessions.print', [$register, $session]))
        ->assertOk()->assertSee('Arqueo de caja')->assertSee('Imprimir arqueo');
    $other = User::factory()->create(['warehouse_id' => Warehouse::create(['name' => 'Externo'])->id]);
    $other->givePermissionTo('cash.sessions.view');
    $this->actingAs($other)->get(route('cash-registers.sessions.print', [$register, $session]))->assertNotFound();
});

test('the cash screen closes a shift with a fifty cent denomination', function () {
    [$register, $user] = cashFixture();
    foreach (['cash.sessions.view', 'cash.sessions.close'] as $permission) {
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);
    }
    $session = app(OpenCashSession::class)->handle($register->id, $user, [100 => 0]);
    Livewire::actingAs($user)->test(Sessions::class, ['cashRegister' => $register])
        ->set('counts.0_5', 1)
        ->set('notes', 'Sobrante de prueba')
        ->call('close', $session->id)
        ->assertHasNoErrors();
    expect($session->refresh()->counted_cash)->toBe('0.50');
});
