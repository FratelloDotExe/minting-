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
        Schema::create('drops', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contract_address', 42);
            $table->string('chain')->default('ethereum');
            $table->string('mint_function')->default('mint(uint256)');
            $table->decimal('mint_price', 30, 18)->default(0); // in ETH
            $table->integer('max_per_wallet')->default(1);
            $table->integer('max_supply')->nullable();
            $table->timestamp('mint_start_at')->nullable();
            $table->boolean('has_whitelist')->default(false);
            $table->text('merkle_root')->nullable();
            $table->enum('status', ['pending', 'live', 'sold_out', 'cancelled'])->default('pending');
            $table->json('abi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drops');
    }
};
