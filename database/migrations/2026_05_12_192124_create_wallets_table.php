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
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->string('address', 42)->unique();
            $table->text('private_key_encrypted'); // AES-256 via Laravel encrypt()
            $table->string('chain')->default('ethereum'); // ethereum | solana
            $table->decimal('eth_balance', 30, 18)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('cooldown_until')->nullable();
            $table->integer('total_mints')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
