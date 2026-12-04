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
            ['name' => 'INE', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'IFE', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'RFC', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'CURP', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
