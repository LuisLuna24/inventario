<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cash_register_user')) {
            Schema::create('cash_register_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cash_register_id')->constrained();
                $table->foreignId('user_id')->constrained();
                $table->timestamp('assigned_from');
                $table->timestamp('assigned_until')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('assigned_by')->nullable()->constrained('users');
                $table->string('reason', 255)->nullable();
                $table->index(['cash_register_id', 'user_id', 'is_active']);
            });
        }
        if (! Schema::hasColumn('cash_sessions', 'responsible_user_id')) {
            Schema::table('cash_sessions', function (Blueprint $table) {
                $table->foreignId('responsible_user_id')->nullable()->constrained('users');
                $table->foreignId('assigned_by')->nullable()->constrained('users');
                $table->string('assignment_reason', 255)->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users');
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_status', 20)->nullable();
                $table->text('review_reason')->nullable();
                $table->index(['responsible_user_id', 'status']);
            });
        }
        DB::table('cash_sessions')->update(['responsible_user_id' => DB::raw('opened_by')]);
        if (! Schema::hasColumn('cash_counts', 'count_type')) {
            Schema::table('cash_counts', function (Blueprint $table) {
                $table->string('count_type', 10)->default('closing');
            });
        }
        if (! Schema::hasIndex('cash_counts', 'cash_counts_cash_session_id_count_type_denomination_unique')) {
            Schema::table('cash_counts', function (Blueprint $table) {
                $table->unique(['cash_session_id', 'count_type', 'denomination']);
            });
        }
        if (Schema::hasIndex('cash_counts', 'cash_counts_cash_session_id_denomination_unique')) {
            Schema::table('cash_counts', function (Blueprint $table) {
                $table->dropUnique(['cash_session_id', 'denomination']);
            });
        }
        if (! Schema::hasColumn('sale_payments', 'cash_received')) {
            Schema::table('sale_payments', function (Blueprint $table) {
                $table->decimal('cash_received', 14, 2)->nullable();
                $table->decimal('change_amount', 14, 2)->nullable();
            });
        }
        if (! Schema::hasColumn('cash_movements', 'category')) {
            Schema::table('cash_movements', function (Blueprint $table) {
                $table->string('category', 35)->nullable();
                $table->string('receipt_path')->nullable();
                $table->index(['cash_session_id', 'approval_status', 'occurred_at']);
            });
        }
        if (! Schema::hasColumn('audit_logs', 'cash_register_id')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->foreignId('cash_register_id')->nullable()->constrained();
                $table->foreignId('cash_session_id')->nullable()->constrained();
                $table->string('user_agent', 500)->nullable();
                $table->uuid('operation_id')->nullable();
                $table->index(['cash_session_id', 'occurred_at']);
                $table->index(['user_id', 'occurred_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('audit_logs', fn (Blueprint $table) => $table->dropConstrainedForeignId('cash_session_id'));
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_register_id');
            $table->dropColumn(['user_agent', 'operation_id']);
        });
        Schema::table('cash_movements', fn (Blueprint $table) => $table->dropColumn(['category', 'receipt_path']));
        Schema::table('sale_payments', fn (Blueprint $table) => $table->dropColumn(['cash_received', 'change_amount']));
        Schema::table('cash_counts', function (Blueprint $table) {
            $table->unique(['cash_session_id', 'denomination']);
        });
        Schema::table('cash_counts', function (Blueprint $table) {
            $table->dropUnique(['cash_session_id', 'count_type', 'denomination']);
            $table->dropColumn('count_type');
        });
        Schema::table('cash_sessions', function (Blueprint $table) {
            foreach (['responsible_user_id', 'assigned_by', 'reviewed_by'] as $column) {
                $table->dropConstrainedForeignId($column);
            } $table->dropColumn(['assignment_reason', 'reviewed_at', 'review_status', 'review_reason']);
        });
        Schema::dropIfExists('cash_register_user');
    }
};
