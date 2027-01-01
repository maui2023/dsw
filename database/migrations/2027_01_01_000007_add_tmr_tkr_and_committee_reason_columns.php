<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_occupancies', function (Blueprint $table) {
            $table->date('tmr_date')->nullable()->after('moved_out_at');
            $table->date('tkr_date')->nullable()->after('tmr_date')->index();
        });

        Schema::table('committee_assignments', function (Blueprint $table) {
            $table->text('change_reason')->nullable()->after('is_active');
            $table->string('reason_letter_path')->nullable()->after('change_reason');
            $table->foreignId('changed_by')->nullable()->after('reason_letter_path')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('committee_assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('changed_by');
            $table->dropColumn(['change_reason', 'reason_letter_path']);
        });

        Schema::table('unit_occupancies', function (Blueprint $table) {
            $table->dropIndex(['tkr_date']);
            $table->dropColumn(['tmr_date', 'tkr_date']);
        });
    }
};
