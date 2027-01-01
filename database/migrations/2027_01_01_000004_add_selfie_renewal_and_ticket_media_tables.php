<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('avatar_updated_at')->nullable()->after('avatar_path');
        });

        Schema::table('family_members', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('notes');
            $table->timestamp('photo_updated_at')->nullable()->after('photo_path');
        });

        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_ticket_id')->constrained('maintenance_tickets')->cascadeOnDelete();
            $table->string('file_type', 16)->default('image'); // image, video
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_attachments');

        Schema::table('family_members', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'photo_updated_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_updated_at');
        });
    }
};
