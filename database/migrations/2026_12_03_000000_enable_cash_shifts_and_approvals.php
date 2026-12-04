<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('cash_sessions', 'cash_sessions_cash_register_id_status_index')) {
            Schema::table('cash_sessions', function (Blueprint $table): void {
                $table->index(['cash_register_id', 'status']);
            });
        }
        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->dropUnique(['cash_register_id', 'business_date']);
        });

        Schema::table('cash_movements', function (Blueprint $table): void {
            $table->string('approval_status', 20)->default('approved');
            $table->timestamp('authorized_at')->nullable();
        });

        DB::table('cash_movements')->update(['approval_status' => 'approved']);

        Schema::table('sale_payments', function (Blueprint $table): void {
            $table->foreignId('cash_session_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('sale_payments', function (Blueprint $table): void {
            $table->foreignId('cash_session_id')->nullable(false)->change();
        });
        Schema::table('cash_movements', function (Blueprint $table): void {
            $table->dropColumn(['approval_status', 'authorized_at']);
        });
        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->unique(['cash_register_id', 'business_date']);
        });
        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->dropIndex(['cash_register_id', 'status']);
        });
    }
};
