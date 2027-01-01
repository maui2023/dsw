<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ajk_elections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rkat_id')->constrained('rkats')->cascadeOnDelete();
            $table->foreignId('block_id')->constrained('blocks')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('year')->default(2027);
            $table->string('status', 24)->default('open')->index(); // open, closed
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ajk_election_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ajk_election_id')->constrained('ajk_elections')->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('ajk_election_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ajk_election_id')->constrained('ajk_elections')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['ajk_election_id', 'user_id']);
        });

        Schema::create('ajk_election_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ajk_election_id')->constrained('ajk_elections')->cascadeOnDelete();
            $table->foreignId('position_id')->constrained('ajk_election_positions')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('ajk_election_candidates')->cascadeOnDelete();
            $table->foreignId('voter_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->timestamps();

            $table->unique(['ajk_election_id', 'position_id', 'voter_user_id'], 'ajk_vote_unique_pos_voter');
            $table->unique(['ajk_election_id', 'candidate_id', 'voter_user_id'], 'ajk_vote_unique_cand_voter');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ajk_election_votes');
        Schema::dropIfExists('ajk_election_candidates');
        Schema::dropIfExists('ajk_election_positions');
        Schema::dropIfExists('ajk_elections');
    }
};
