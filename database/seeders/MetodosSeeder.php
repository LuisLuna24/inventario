<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MetodosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $methods = [
            ['code' => 'EFEC', 'method' => 'Efectivo', 'is_cash' => '1'],
            ['code' => 'TRAN', 'method' => 'Transferencia', 'is_cash' => '0'],
            ['code' => 'TARJ', 'method' => 'Tarjeta', 'is_cash' => '0'],
        ];
    }
}
