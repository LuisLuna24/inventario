<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionsSeeder extends Seeder
{
    private const PERMISSIONS = [
        'categories.view', 'categories.create', 'categories.update', 'categories.delete',
        'products.view', 'products.create', 'products.update', 'products.delete',
        'warehouses.view', 'warehouses.create', 'warehouses.update', 'warehouses.delete',
        'methods.view', 'methods.create', 'methods.update', 'methods.delete',
        'identities.view', 'identities.create', 'identities.update', 'identities.delete',
        'customers.view', 'customers.create', 'customers.update', 'customers.delete',
        'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete',
        'purchases.view', 'purchases.create', 'purchases.update', 'purchases.confirm',
        'inventory-adjustments.view', 'inventory-adjustments.create', 'inventory-adjustments.apply', 'inventory-adjustments.cancel', 'inventory-adjustments.types.manage',
        'transfers.view', 'transfers.create', 'transfers.update', 'transfers.delete', 'transfers.send', 'transfers.receive',
        'quotes.view', 'quotes.create', 'quotes.update',
        'sales.view', 'sales.create', 'sales.cancel',
        'cash.registers.manage', 'cash.registers.assign',
        'cash.sessions.view', 'cash.sessions.open', 'cash.sessions.close', 'cash.sessions.override', 'cash.sessions.close.any',
        'cash.movements.create', 'cash.movements.authorize',
        'cash.differences.review', 'cash.differences.approve',
        'employees.view', 'employees.create', 'employees.update',
        'roles.view', 'roles.create', 'roles.update', 'roles.delete',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $registrar->forgetCachedPermissions();

        $admin = Role::findOrCreate('Administrador', 'web');
        $admin->givePermissionTo(Permission::where('guard_name', 'web')->get());

        // Solo al crearlo: volver a sembrar no debe deshacer lo configurado en el módulo de roles.
        $manager = Role::findOrCreate('Encargado', 'web');
        if ($manager->wasRecentlyCreated) {
            $manager->givePermissionTo(['cash.sessions.view', 'cash.movements.authorize', 'cash.differences.review', 'cash.differences.approve']);
        }

        User::query()->whereHas('typeUser', fn ($query) => $query->where('name', 'Administrador'))
            ->each(fn (User $user) => $user->assignRole($admin));
    }
}
