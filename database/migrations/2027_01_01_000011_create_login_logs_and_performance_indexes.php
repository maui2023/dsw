<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_login_at')->nullable()->after('pdpa_accepted_at')->index();
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
        });

        Schema::create('login_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rkat_id')->nullable()->constrained('rkats')->nullOnDelete();
            $table->foreignId('block_id')->nullable()->constrained('blocks')->nullOnDelete();
            $table->string('role', 32)->nullable();
            $table->string('login_type', 16)->default('resident'); // resident, staff
            $table->string('event', 32)->index(); // otp_requested, otp_blocked_daily_limit, otp_failed, login_success, logout
            $table->string('identifier', 64)->nullable();
            $table->string('phone_masked', 32)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['rkat_id', 'created_at'], 'login_logs_rkat_created_idx');
            $table->index(['event', 'created_at'], 'login_logs_event_created_idx');
        });

        // Indeks prestasi tambahan untuk hapuskan full table scan
        Schema::table('unit_occupancies', function (Blueprint $table) {
            $table->index(['unit_id', 'is_current'], 'unit_occ_unit_current_idx');
            $table->index(['user_id', 'is_current'], 'unit_occ_user_current_idx');
        });

        Schema::table('committee_assignments', function (Blueprint $table) {
            $table->index(['user_id', 'is_active'], 'comm_assign_user_active_idx');
            $table->index(['block_id', 'is_active'], 'comm_assign_block_active_idx');
        });

        Schema::table('otp_challenges', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'otp_chal_user_created_idx');
            $table->index(['phone_e164', 'created_at'], 'otp_chal_phone_created_idx');
        });

        Schema::table('maintenance_tickets', function (Blueprint $table) {
            $table->index(['rkat_id', 'status'], 'tickets_rkat_status_idx');
            $table->index(['block_id', 'status'], 'tickets_block_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_tickets', function (Blueprint $table) {
            $table->dropIndex('tickets_rkat_status_idx');
            $table->dropIndex('tickets_block_status_idx');
        });

        Schema::table('otp_challenges', function (Blueprint $table) {
            $table->dropIndex('otp_chal_user_created_idx');
            $table->dropIndex('otp_chal_phone_created_idx');
        });

        Schema::table('committee_assignments', function (Blueprint $table) {
            $table->dropIndex('comm_assign_user_active_idx');
            $table->dropIndex('comm_assign_block_active_idx');
        });

        Schema::table('unit_occupancies', function (Blueprint $table) {
            $table->dropIndex('unit_occ_unit_current_idx');
            $table->dropIndex('unit_occ_user_current_idx');
        });

        Schema::dropIfExists('login_logs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['last_login_at']);
            $table->dropColumn(['last_login_at', 'last_login_ip']);
        });
    }
};
