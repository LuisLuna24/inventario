<?php

use App\Models\CashRegister;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Cash\AuthorizeCashMovement;
use App\Services\Cash\CashSessionSummary;
use App\Services\Cash\CloseCashSession;
use App\Services\Cash\OpenCashSession;
use App\Services\Cash\RecordManualCashMovement;
use App\Services\Cash\ReviewCashSession;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('only assigned operator can open and close, and a different reviewer approves discrepancies', function () {
    $warehouse = Warehouse::create(['name' => 'Seguridad']);
    $operator = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $other = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $register = CashRegister::create(['warehouse_id' => $warehouse->id, 'name' => 'Caja segura', 'code' => 'S1']);
    foreach (['cash.sessions.open', 'cash.sessions.close', 'cash.differences.approve'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }
    $operator->givePermissionTo(['cash.sessions.open', 'cash.sessions.close', 'cash.differences.approve']);
    $other->givePermissionTo(['cash.sessions.open', 'cash.sessions.close', 'cash.differences.approve']);
    Role::findOrCreate('Encargado', 'web');
    $other->assignRole('Encargado');

    expect(fn () => app(OpenCashSession::class)->handle($register->id, $operator, [100 => 1]))->toThrow(DomainException::class);
    $register->assignedUsers()->attach($operator->id, ['assigned_from' => now(), 'is_active' => true]);
    $session = app(OpenCashSession::class)->handle($register->id, $operator, [100 => 1]);
    expect($session->opening_amount)->toBe('100.00')
        ->and($session->cashCounts()->where('count_type', 'opening')->count())->toBe(1);
    expect(fn () => app(CloseCashSession::class)->handle($session->id, $other, [50 => 1], 'Faltante'))->toThrow(DomainException::class);
    expect(fn () => app(CloseCashSession::class)->handle($session->id, $operator, [50 => 1]))->toThrow(DomainException::class);
    $closed = app(CloseCashSession::class)->handle($session->id, $operator, [50 => 1], 'Faltante de $50');
    expect($closed->status)->toBe('pending_review');
    expect(fn () => app(ReviewCashSession::class)->handle($session->id, $operator, true, 'Revisado'))->toThrow(DomainException::class);
    expect(app(ReviewCashSession::class)->handle($session->id, $other, true, 'Revisado')->status)->toBe('closed');
});

test('manual movements need independent approval and rejected movements do not alter expected cash', function () {
    $warehouse = Warehouse::create(['name' => 'Movimientos']);
    $operator = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $manager = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $register = CashRegister::create(['warehouse_id' => $warehouse->id, 'name' => 'Caja', 'code' => 'M1']);
    $register->assignedUsers()->attach($operator->id, ['assigned_from' => now(), 'is_active' => true]);
    foreach (['cash.sessions.open', 'cash.movements.create', 'cash.movements.authorize'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }
    $operator->givePermissionTo(['cash.sessions.open', 'cash.movements.create', 'cash.movements.authorize']);
    $manager->givePermissionTo('cash.movements.authorize');
    Role::findOrCreate('Encargado', 'web');
    $manager->assignRole('Encargado');
    $session = app(OpenCashSession::class)->handle($register->id, $operator, [100 => 1]);
    $movement = app(RecordManualCashMovement::class)->handle($session->id, $operator, 'out', 25, 'Retiro', 'withdrawal');
    expect(fn () => app(AuthorizeCashMovement::class)->handle($movement->id, $operator, true))->toThrow(DomainException::class);
    app(AuthorizeCashMovement::class)->handle($movement->id, $manager, false);
    expect(app(CashSessionSummary::class)->expected($session))->toBe(100.0);
});
