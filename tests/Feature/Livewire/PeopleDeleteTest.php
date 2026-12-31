<?php

use App\Livewire\Tables\Peoples\Customers\CustomerTable;
use App\Livewire\Tables\Peoples\Suppliers\SupplierTable;
use App\Models\Customer;
use App\Models\Identity;
use App\Models\Quote;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\PermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(PermissionsSeeder::class);
    $this->person = [
        'identity_id' => Identity::create(['name' => 'RFC'])->id,
        'document_number' => 'ABC123',
        'name' => 'Persona',
        'email' => 'persona@example.com',
        'phone' => '5551234567',
        'address' => 'Centro',
    ];
});

test('deleting people requires permission', function (string $table, string $model) {
    $record = $model::create($this->person);

    Livewire::actingAs(User::factory()->create())->test($table)
        ->call('delete', $record->id)
        ->assertForbidden();

    expect($record->fresh())->not->toBeNull();

    Livewire::actingAs(User::factory()->create()->assignRole('Administrador'))->test($table)
        ->call('delete', $record->id);

    expect($record->fresh())->toBeNull();
})->with([
    [CustomerTable::class, Customer::class],
    [SupplierTable::class, Supplier::class],
]);

test('a customer with related records is not deleted', function () {
    $customer = Customer::create($this->person);
    $admin = User::factory()->create()->assignRole('Administrador');
    Quote::unguarded(fn () => Quote::create([
        'customer_id' => $customer->id,
        'warehouse_id' => Warehouse::create(['name' => 'Central', 'location' => 'Centro'])->id,
        'voucher_type' => 'quote',
        'serie' => 'C',
        'correlative' => '1',
        'date' => now(),
        'total' => 0,
    ]));

    Livewire::actingAs($admin)->test(CustomerTable::class)->call('delete', $customer->id);

    expect($customer->fresh())->not->toBeNull();
});
