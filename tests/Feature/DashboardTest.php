<?php

use App\Livewire\Modules\Dashboard\Index as Dashboard;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

afterEach(function (): void {
    Carbon::setTestNow();
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSeeLivewire(Dashboard::class);
});

test('dashboard sales summaries only include completed sales from the user warehouse', function () {
    Carbon::setTestNow('2026-11-27 12:00:00');

    $warehouse = Warehouse::create(['name' => 'Central']);
    $otherWarehouse = Warehouse::create(['name' => 'Norte']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $otherUser = User::factory()->create(['warehouse_id' => $otherWarehouse->id]);

    createDashboardSale($user, $warehouse, '2026-11-05 10:00:00', 100);
    createDashboardSale($user, $warehouse, '2026-11-05 12:00:00', 50);
    createDashboardSale($user, $warehouse, '2026-11-06 10:00:00', 500, Sale::STATUS_CANCELLED);
    createDashboardSale($otherUser, $otherWarehouse, '2026-11-05 10:00:00', 900);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->assertViewHas('monthSummary', fn (array $summary): bool => $summary === [
            'sales_total' => 150.0,
            'sales_count' => 2,
            'average_ticket' => 75.0,
        ])
        ->assertViewHas('dailySales', fn ($days): bool => $days->count() === 1
            && (float) $days->first()->sales_total === 150.0);
});

test('dashboard validates and applies an inclusive sales date range', function () {
    $warehouse = Warehouse::create(['name' => 'Central']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);

    createDashboardSale($user, $warehouse, '2026-10-01 00:00:00', 120);
    createDashboardSale($user, $warehouse, '2026-10-31 23:59:59', 80);
    createDashboardSale($user, $warehouse, '2026-11-01 00:00:00', 400);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('dateFrom', '2026-10-01')
        ->set('dateTo', '2026-10-31')
        ->call('applyDateRange')
        ->assertHasNoErrors()
        ->assertViewHas('rangeSummary', fn (array $summary): bool => $summary['sales_total'] === 200.0
            && $summary['sales_count'] === 2)
        ->set('dateFrom', '2026-11-02')
        ->set('dateTo', '2026-11-01')
        ->call('applyDateRange')
        ->assertHasErrors(['dateFrom', 'dateTo']);
});

test('a user can open a cash session for an active register in their warehouse', function () {
    Carbon::setTestNow('2026-11-27 09:00:00');

    $warehouse = Warehouse::create(['name' => 'Central']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $cashRegister = CashRegister::create([
        'warehouse_id' => $warehouse->id,
        'code' => 'CAJA-01',
        'name' => 'Caja principal',
        'is_active' => true,
    ]);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('cashRegisterId', $cashRegister->id)
        ->set('openingAmount', '250.50')
        ->call('openCash')
        ->assertHasNoErrors();

    $session = CashSession::query()->sole();

    expect($session->cash_register_id)->toBe($cashRegister->id)
        ->and($session->opened_by)->toBe($user->id)
        ->and($session->status)->toBe('open')
        ->and($session->opening_amount)->toBe('250.50');
});

test('a cash register cannot be opened twice on the same business day', function () {
    Carbon::setTestNow('2026-11-27 09:00:00');

    $warehouse = Warehouse::create(['name' => 'Central']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $cashRegister = CashRegister::create([
        'warehouse_id' => $warehouse->id,
        'code' => 'CAJA-01',
        'name' => 'Caja principal',
        'is_active' => true,
    ]);

    CashSession::create([
        'cash_register_id' => $cashRegister->id,
        'business_date' => today(),
        'opened_by' => $user->id,
        'opened_at' => now()->subHour(),
        'opening_amount' => 100,
        'status' => 'closed',
        'closed_by' => $user->id,
        'closed_at' => now(),
    ]);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('cashRegisterId', $cashRegister->id)
        ->set('openingAmount', '50')
        ->call('openCash')
        ->assertHasErrors(['cashRegisterId']);

    expect(CashSession::count())->toBe(1);
});

test('closing cash stores expected counted and difference amounts', function () {
    Carbon::setTestNow('2026-11-27 18:00:00');

    $warehouse = Warehouse::create(['name' => 'Central']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $cashRegister = CashRegister::create([
        'warehouse_id' => $warehouse->id,
        'code' => 'CAJA-01',
        'name' => 'Caja principal',
        'is_active' => true,
    ]);
    $session = CashSession::create([
        'cash_register_id' => $cashRegister->id,
        'business_date' => today(),
        'opened_by' => $user->id,
        'opened_at' => now()->subHours(8),
        'opening_amount' => 200,
        'status' => 'open',
    ]);

    CashMovement::create([
        'cash_session_id' => $session->id,
        'direction' => 'in',
        'movement_type' => 'sale_payment',
        'amount' => 350,
        'created_by' => $user->id,
        'occurred_at' => now()->subHour(),
    ]);
    CashMovement::create([
        'cash_session_id' => $session->id,
        'direction' => 'out',
        'movement_type' => 'purchase_payment',
        'amount' => 75,
        'created_by' => $user->id,
        'occurred_at' => now()->subMinutes(30),
    ]);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('cashRegisterId', $cashRegister->id)
        ->set('countedCash', '480')
        ->call('closeCash')
        ->assertHasNoErrors();

    $session->refresh();

    expect($session->status)->toBe('closed')
        ->and($session->closed_by)->toBe($user->id)
        ->and($session->expected_cash)->toBe('475.00')
        ->and($session->counted_cash)->toBe('480.00')
        ->and($session->cash_difference)->toBe('5.00');
});

function createDashboardSale(
    User $user,
    Warehouse $warehouse,
    string $date,
    float $total,
    string $status = Sale::STATUS_COMPLETED,
): Sale {
    return Sale::create([
        'warehouse_id' => $warehouse->id,
        'created_by' => $user->id,
        'voucher_type' => 'sale',
        'serie' => 'TEST',
        'correlative' => uniqid(),
        'date' => $date,
        'subtotal' => $total,
        'discount_total' => 0,
        'tax_total' => 0,
        'total' => $total,
        'status' => $status,
    ]);
}
