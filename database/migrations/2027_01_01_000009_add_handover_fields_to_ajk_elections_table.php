<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ajk_elections', function (Blueprint $table) {
            $table->timestamp('handed_over_at')->nullable()->after('status');
            $table->foreignId('handed_over_by')->nullable()->after('handed_over_at')->constrained('users')->nullOnDelete();
            $table->text('handover_notes')->nullable()->after('handed_over_by');
        });
    }

    public function down(): void
    {
        Schema::table('ajk_elections', function (Blueprint $table) {
            $table->dropConstrainedForeignId('handed_over_by');
            $table->dropColumn(['handed_over_at', 'handover_notes']);
        });
    }
};
