<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('block_fee_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rkat_id')->constrained('rkats')->cascadeOnDelete();
            $table->foreignId('block_id')->constrained('blocks')->cascadeOnDelete();
            $table->string('title', 150);
            $table->decimal('amount_per_unit', 10, 2);
            $table->date('due_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active')->index(); // active, closed
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('block_fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained('block_fee_collections')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount_paid', 10, 2);
            $table->string('payment_method', 32)->default('Tunai');
            $table->date('paid_at');
            $table->string('receipt_path')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['collection_id', 'unit_id'], 'block_fee_payment_unique_col_unit');
        });

        Schema::create('block_finance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rkat_id')->constrained('rkats')->cascadeOnDelete();
            $table->foreignId('block_id')->constrained('blocks')->cascadeOnDelete();
            $table->string('type', 10)->index(); // in, out
            $table->string('category', 64)->default('Am');
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->decimal('amount', 12, 2);
            $table->date('entry_date')->index();
            $table->string('payment_method', 32)->default('Tunai');
            $table->string('reference_no', 64)->nullable();
            $table->string('receipt_path')->nullable();
            $table->foreignId('collection_payment_id')->nullable()->constrained('block_fee_payments')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('block_finance_entries');
        Schema::dropIfExists('block_fee_payments');
        Schema::dropIfExists('block_fee_collections');
    }
};
