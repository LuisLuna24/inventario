<?php

use App\Livewire\Modules\CashRegisters\Sessions;
use App\Models\CashRegister;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Cash\AuthorizeCashMovement;
use App\Services\Cash\CashSessionSummary;
use App\Services\Cash\CloseCashSession;
use App\Services\Cash\OpenCashSession;
use App\Services\Cash\RecordManualCashMovement;
use App\Services\Cash\ReviewCashSession;
use Livewire\Livewire;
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
    expect(fn () => app(AuthorizeCashMovement::class)->handle($movement->id, $manager, false, '  '))->toThrow(DomainException::class);
    $cancelled = app(AuthorizeCashMovement::class)->handle($movement->id, $manager, false, 'Duplicado');
    expect($cancelled->only(['approval_status', 'cancellation_reason', 'authorized_by']))->toBe(['approval_status' => 'rejected', 'cancellation_reason' => 'Duplicado', 'authorized_by' => $manager->id])
        ->and($cancelled->authorized_at)->not->toBeNull()
        ->and(app(CashSessionSummary::class)->expected($session))->toBe(100.0);

    Role::findOrCreate('Administrador', 'web');
    $operator->assignRole('Administrador');
    $own = app(RecordManualCashMovement::class)->handle($session->id, $operator, 'out', 10, 'Retiro propio', 'withdrawal');
    expect(app(AuthorizeCashMovement::class)->handle($own->id, $operator->fresh(), true)->approval_status)->toBe('approved');

    $late = app(RecordManualCashMovement::class)->handle($session->id, $operator, 'out', 5, 'Retiro tardío', 'withdrawal');
    $session->update(['status' => 'closed']);
    expect(fn () => app(AuthorizeCashMovement::class)->handle($late->id, $manager, false, 'Tarde'))->toThrow(DomainException::class);
});

test('override opens an unassigned register, but only in the same warehouse', function () {
    $warehouse = Warehouse::create(['name' => 'Override']);
    $register = CashRegister::create(['warehouse_id' => $warehouse->id, 'name' => 'Caja', 'code' => 'O1']);
    foreach (['cash.sessions.open', 'cash.sessions.override'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }
    $admin = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $admin->givePermissionTo(['cash.sessions.open', 'cash.sessions.override']);
    $outsider = User::factory()->create(['warehouse_id' => Warehouse::create(['name' => 'Otro'])->id]);
    $outsider->givePermissionTo(['cash.sessions.open', 'cash.sessions.override']);

    expect(fn () => app(OpenCashSession::class)->handle($register->id, $outsider, [100 => 1]))->toThrow(Illuminate\Database\Eloquent\ModelNotFoundException::class)
        ->and(app(OpenCashSession::class)->handle($register->id, $admin, [100 => 1])->responsible_user_id)->toBe($admin->id);
});

test('the cancel dialog needs permission and a reason, and keeps the movement in the history', function () {
    $warehouse = Warehouse::create(['name' => 'Modal']);
    $operator = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $manager = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $register = CashRegister::create(['warehouse_id' => $warehouse->id, 'name' => 'Caja', 'code' => 'MD1']);
    $register->assignedUsers()->attach($operator->id, ['assigned_from' => now(), 'is_active' => true]);
    foreach (['cash.sessions.view', 'cash.sessions.open', 'cash.movements.create', 'cash.movements.authorize'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }
    $operator->givePermissionTo(['cash.sessions.view', 'cash.sessions.open', 'cash.movements.create']);
    $manager->givePermissionTo(['cash.sessions.view', 'cash.movements.authorize']);
    $session = app(OpenCashSession::class)->handle($register->id, $operator, [100 => 1]);
    $movement = app(RecordManualCashMovement::class)->handle($session->id, $operator, 'out', 25, 'Retiro', 'withdrawal');

    Livewire::actingAs($operator)->test(Sessions::class, ['cashRegister' => $register])
        ->assertDontSee('wire:click="startCancel(', false)
        ->call('startCancel', $movement->id)->assertForbidden();

    Livewire::actingAs($manager)->test(Sessions::class, ['cashRegister' => $register])
        ->assertSee('wire:click="validateMovement('.$movement->id.')"', false)
        ->call('startCancel', $movement->id)->assertSet('showCancel', true)
        ->call('cancelMovement')->assertHasErrors('cancelReason')
        ->set('cancelReason', 'Capturado dos veces')->call('cancelMovement')->assertHasNoErrors()->assertSet('showCancel', false)
        ->assertSee('Cancelado')->assertSee('Motivo: Capturado dos veces')->assertSee('Canceló: '.$manager->name)
        ->assertDontSee('wire:click="startCancel(', false);
});
