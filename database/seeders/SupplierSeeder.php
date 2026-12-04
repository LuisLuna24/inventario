<?php

namespace Database\Seeders;

use App\Models\Identity;
use App\Models\Supplier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $individual = Identity::where('name', 'Persona física')->firstOrFail();
        $company = Identity::where('name', 'Persona moral')->firstOrFail();

        Supplier::insert([
            [
                'identity_id' => $individual->id,
                'document_number' => 'CURP-PROV-001',
                'name' => 'Distribuidora La Central',
                'address' => 'Av. Cuauhtémoc 120, Ixtapaluca, Estado de México',
                'email' => 'ventas@distribuidoracentral.test',
                'phone' => '5555550101',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'identity_id' => $company->id,
                'document_number' => 'RFC-DIS-002',
                'name' => 'Comercializadora Luna Norte',
                'address' => 'Calle Industria 45, Chalco, Estado de México',
                'email' => 'contacto@lunanorte.test',
                'phone' => '5555550102',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
