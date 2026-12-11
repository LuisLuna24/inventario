<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['cash.registers.manage', 'cash.sessions.view', 'cash.sessions.open', 'cash.sessions.close', 'cash.movements.create', 'cash.movements.authorize', 'cash.registers.assign', 'cash.sessions.override', 'cash.sessions.close.any', 'cash.differences.review', 'cash.differences.approve'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $admin = Role::findOrCreate('Administrador', 'web');
        $admin->givePermissionTo(Permission::where('name', 'like', 'cash.%')->get());
        $manager = Role::findOrCreate('Encargado', 'web');
        $manager->givePermissionTo(Permission::whereIn('name', ['cash.sessions.view', 'cash.movements.authorize', 'cash.differences.review', 'cash.differences.approve'])->get());
        User::query()->whereHas('typeUser', fn ($query) => $query->where('name', 'Administrador'))
            ->each(fn (User $user) => $user->assignRole($admin));
    }
}
