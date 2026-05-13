<?php

namespace App\Services\MintBot;

use App\Models\Wallet;
use Illuminate\Support\Facades\Cache;

class WalletRotatorService
{
    public function pick(string $chain = 'ethereum'): Wallet
    {
        $wallet = Wallet::where('chain', $chain)
            ->where('is_active', true)
            ->where(fn($q) => $q->whereNull('cooldown_until')
                                ->orWhere('cooldown_until', '<', now()))
            ->inRandomOrder() // basic rotation; replace with round-robin via Redis cursor
            ->first();

        if (!$wallet) {
            throw new \RuntimeException('No available wallets in pool');
        }

        return $wallet;
    }

    /**
     * True round-robin using Redis to track last-used index.
     */
    public function pickRoundRobin(string $chain = 'ethereum'): Wallet
    {
        $wallets = Wallet::where('chain', $chain)
            ->where('is_active', true)
            ->where(fn($q) => $q->whereNull('cooldown_until')
                                ->orWhere('cooldown_until', '<', now()))
            ->orderBy('id')
            ->get();

        if ($wallets->isEmpty()) {
            throw new \RuntimeException('No available wallets');
        }

        $key   = "mintbot:wallet_cursor:{$chain}";
        $index = (int) Cache::get($key, 0) % $wallets->count();
        Cache::put($key, $index + 1, now()->addHours(24));

        return $wallets[$index];
    }
}
