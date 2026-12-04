<?php

namespace Database\Seeders;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['cash.registers.manage', 'cash.sessions.view', 'cash.sessions.open', 'cash.sessions.close', 'cash.movements.create', 'cash.movements.authorize'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $admin = Role::findOrCreate('Administrador', 'web');
        $admin->givePermissionTo(Permission::where('name', 'like', 'cash.%')->get());
        User::query()->whereHas('typeUser', fn ($query) => $query->where('name', 'Administrador'))
            ->each(fn (User $user) => $user->assignRole($admin));
    }
}
