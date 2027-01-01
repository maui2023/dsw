<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('family_members', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->after('relationship');
            $table->string('ic_number', 20)->nullable()->after('age');
            $table->string('occupation', 120)->nullable()->after('ic_number');
        });
    }

    public function down(): void
    {
        Schema::table('family_members', function (Blueprint $table) {
            $table->dropColumn(['date_of_birth', 'ic_number', 'occupation']);
        });
    }
};
