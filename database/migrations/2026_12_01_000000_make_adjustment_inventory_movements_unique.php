<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->unique('adjustment_item_id');
        });
    }

    public function down(): void
    {
        // MySQL uses this unique index to support the foreign key. Drop and
        // recreate the FK so the unique index can be removed safely.
        Schema::table('inventories', function (Blueprint $table): void {
            $table->dropForeign(['adjustment_item_id']);
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->dropUnique(['adjustment_item_id']);
        });

        Schema::table('inventories', function (Blueprint $table): void {
            $table->foreign('adjustment_item_id')
                ->references('id')
                ->on('inventory_adjustment_items')
                ->nullOnDelete();
        });
    }
};
