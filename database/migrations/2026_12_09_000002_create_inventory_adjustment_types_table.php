<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_adjustment_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('direction', 10);
            $table->string('name', 100);
            $table->string('movement_type', 30);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['direction', 'is_active', 'sort_order']);
        });

        DB::table('inventory_adjustment_types')->insert([
            ['code' => 'increase', 'direction' => 'entry', 'name' => 'Entrada por corrección', 'movement_type' => 'inventory_adjustment_increase', 'is_active' => true, 'sort_order' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'decrease', 'direction' => 'exit', 'name' => 'Salida por merma o pérdida', 'movement_type' => 'inventory_adjustment_decrease', 'is_active' => true, 'sort_order' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'count', 'direction' => 'count', 'name' => 'Conteo físico', 'movement_type' => 'inventory_count', 'is_active' => true, 'sort_order' => 10, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_adjustment_types');
    }
};
