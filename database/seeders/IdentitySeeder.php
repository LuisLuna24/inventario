<?php

namespace Database\Seeders;

use App\Models\Identity;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class IdentitySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Identity::insert([
            ['name' => 'Persona física', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Persona moral', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
