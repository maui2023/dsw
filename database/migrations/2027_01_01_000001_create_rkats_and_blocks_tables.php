<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rkats', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 120)->unique();
            $table->string('address')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rkat_id')->constrained('rkats')->cascadeOnDelete();
            $table->string('code', 16);
            $table->string('name', 100);
            $table->unsignedInteger('total_floors')->default(0);
            $table->unsignedInteger('doors_per_floor')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['rkat_id', 'code']);
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('block_id')->constrained('blocks')->cascadeOnDelete();
            $table->unsignedInteger('floor');
            $table->unsignedInteger('door');
            $table->string('unit_code', 32)->index();
            $table->string('status', 24)->default('vacant')->index(); // occupied, vacant, maintenance
            $table->timestamps();

            $table->unique(['block_id', 'unit_code']);
        });

        Schema::create('unit_occupancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('moved_in_at')->nullable();
            $table->timestamp('moved_out_at')->nullable();
            $table->boolean('is_current')->default(true)->index();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('manager_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('block_id')->constrained('blocks')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'block_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manager_blocks');
        Schema::dropIfExists('unit_occupancies');
        Schema::dropIfExists('units');
        Schema::dropIfExists('blocks');
        Schema::dropIfExists('rkats');
    }
};
