<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfers', function (Blueprint $table) {
            $table->boolean('is_request')->default(false);
            $table->string('rejection_reason', 500)->nullable();
        });

        Schema::table('transfer_items', function (Blueprint $table) {
            $table->decimal('requested_quantity', 14, 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transfers', function (Blueprint $table) {
            $table->dropColumn(['is_request', 'rejection_reason']);
        });

        Schema::table('transfer_items', function (Blueprint $table) {
            $table->dropColumn('requested_quantity');
        });
    }
};
