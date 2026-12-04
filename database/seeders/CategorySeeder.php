<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Category::insert([
            ['name' => 'Papelería', 'description' => 'Útiles y materiales de oficina y escuela', 'porcent' => 25, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Limpieza', 'description' => 'Productos para limpieza del hogar y negocio', 'porcent' => 20, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Abarrotes', 'description' => 'Productos básicos de consumo diario', 'porcent' => 15, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
