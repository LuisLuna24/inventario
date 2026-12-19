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

test('closing with a zero count needs explicit confirmation and a reason', function () {
    [$register, $user] = cashFixture();
    foreach (['cash.sessions.view', 'cash.sessions.close'] as $permission) {
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);
    }
    $session = app(OpenCashSession::class)->handle($register->id, $user, [100 => 1]);
    $component = Livewire::actingAs($user)->test(Sessions::class, ['cashRegister' => $register])
        ->call('startClose', $session->id)->assertSeeHtml('inputmode="numeric"')->assertSeeHtml('$event.target.select()', false)->set('closeStep', 2)->assertSee('Confirmo que no hay efectivo')
        ->call('close', $session->id)
        ->assertHasErrors('counts');
    expect($session->refresh()->status)->toBe('open');
    $component->set('confirmZero', true)->call('close', $session->id)->assertHasErrors('notes');
    $component->set('notes', 'Caja vacía')->call('close', $session->id)->assertHasNoErrors();
    expect($session->refresh()->status)->toBe('pending_review');
});

test('opening a shift suggests the denominations counted at the last closing', function () {
    [$register, $user] = cashFixture();
    foreach (['cash.sessions.view', 'cash.sessions.open', 'cash.sessions.close'] as $permission) {
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);
    }
    $first = app(OpenCashSession::class)->handle($register->id, $user, [100 => 2, '0.5' => 1]);
    app(\App\Services\Cash\CloseCashSession::class)->handle($first->id, $user, [100 => 2, '0.5' => 1], '');
    Livewire::actingAs($user)->test(Sessions::class, ['cashRegister' => $register])
        ->assertSet('openingCounts.100', 2)
        ->assertSet('openingCounts.0_5', 1)
        ->assertSee('$200.50')
        ->assertSee('sugerido del último cierre')
        ->assertSet('assignmentReason', '')
        ->set('openingCounts.100', 5)
        ->call('open')
        ->set('counts.100', 5)->set('counts.0_5', 1)
        ->call('close', $register->cashSessions()->where('status', 'open')->value('id'))
        ->assertSet('openingCounts.100', 5);
});

test('the history row shows expected, counted and a labelled signed difference', function () {
    [$register, $user] = cashFixture();
    foreach (['cash.sessions.view', 'cash.sessions.open', 'cash.sessions.close'] as $permission) {
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);
    }
    $session = app(OpenCashSession::class)->handle($register->id, $user, [100 => 1]);
    app(\App\Services\Cash\CloseCashSession::class)->handle($session->id, $user, ['100' => 0], 'Caja vacía');
    Livewire::actingAs($user)->test(Sessions::class, ['cashRegister' => $register])
        ->assertSee('En revisión')
        ->assertSee('Faltante')
        ->assertSee('-$100.00')
        ->assertDontSee('$-100.00')
        ->assertSee('Siguiente paso')
        ->assertSee('Imprimir arqueo');
});

test('a reviewer sees the pending difference and the approve action without expanding anything', function () {
    [$register, $user] = cashFixture();
    foreach (['cash.sessions.view', 'cash.sessions.open', 'cash.sessions.close', 'cash.differences.approve'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }
    $user->givePermissionTo(['cash.sessions.view', 'cash.sessions.open', 'cash.sessions.close']);
    $session = app(OpenCashSession::class)->handle($register->id, $user, [100 => 1]);
    app(\App\Services\Cash\CloseCashSession::class)->handle($session->id, $user, ['100' => 0], 'Caja vacía');
    $reviewer = \App\Models\User::factory()->create(['warehouse_id' => $user->warehouse_id]);
    $reviewer->givePermissionTo(['cash.sessions.view', 'cash.differences.approve']);
    Livewire::actingAs($reviewer)->test(Sessions::class, ['cashRegister' => $register])
        ->assertSee('-$100.00')
        ->assertDontSee('$-100.00')
        ->assertSee('Aprobar cierre')
        ->assertSeeHtml('open: true');
});

test('a movement is requested from the in/out toggle and field errors show inline', function () {
    [$register, $user] = cashFixture();
    foreach (['cash.sessions.view', 'cash.sessions.open', 'cash.movements.create'] as $permission) {
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);
    }
    app(OpenCashSession::class)->handle($register->id, $user, [100 => 1]);
    $component = Livewire::actingAs($user)->test(Sessions::class, ['cashRegister' => $register])
        ->assertSee('Registrar retiro')
        ->assertSee('Registrar el primer movimiento')
        ->set('movementDirection', 'in')
        ->assertSet('category', 'deposit')
        ->assertSee('Registrar ingreso')
        ->set('amount', null)->call('record', $register->cashSessions()->value('id'))->assertHasErrors('amount')
        ->set('amount', '10')->set('reason', '')
        ->call('record', $register->cashSessions()->value('id'))
        ->assertHasErrors('reason');
    $component->assertSee($component->errors()->first('reason'));
    $component->set('reason', 'Cambio')->call('record', $register->cashSessions()->value('id'))->assertHasNoErrors();
    expect(\App\Models\CashMovement::where('category', 'deposit')->where('direction', 'in')->exists())->toBeTrue();
});

test('blind close hides the expected amount until the confirmation step', function () {
    config(['cash.blind_close' => true]);
    [$register, $user] = cashFixture();
    foreach (['cash.sessions.view', 'cash.sessions.open', 'cash.sessions.close'] as $permission) {
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);
    }
    $session = app(OpenCashSession::class)->handle($register->id, $user, [100 => 3]);
    Livewire::actingAs($user)->test(Sessions::class, ['cashRegister' => $register])
        ->call('startClose', $session->id)
        ->assertDontSee('Esperado')->assertDontSee('Diferencia')
        ->assertSee('Cierre a ciegas')
        ->call('reviewClose')
        ->assertSet('closeStep', 2)
        ->assertSee('Esperado')->assertSee('$300.00');
});
