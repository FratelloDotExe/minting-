<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mint_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->string('tx_hash', 66)->nullable();
            $table->integer('quantity')->default(1);
            $table->decimal('gas_used', 20, 0)->nullable();
            $table->decimal('gas_price_gwei', 20, 9)->nullable();
            $table->decimal('total_cost_eth', 30, 18)->nullable();
            $table->enum('status', ['pending', 'submitted', 'confirmed', 'failed', 'reverted'])->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mint_attempts');
    }
};
