<?php

namespace App\Services\MintBot;

class AntiBotService
{
    /**
     * Random sleep between 0–2000ms to avoid mempool pattern detection.
     */
    public function jitterDelay(int $minMs = 0, int $maxMs = 2000): void
    {
        usleep(random_int($minMs, $maxMs) * 1000);
    }

    /**
     * Add ±X% noise to gas values to make tx fingerprint less predictable.
     */
    public function applyGasNoise(array $gasParams, float $noisePct = 0.05): array
    {
        $factor = 1 + (mt_rand(-100, 100) / 100) * $noisePct;

        $gasParams['max_fee_wei']      = (int)($gasParams['max_fee_wei'] * $factor);
        $gasParams['priority_fee_wei'] = (int)($gasParams['priority_fee_wei'] * $factor);
        $gasParams['gas_limit']        = (int)($gasParams['gas_limit'] * (1 + abs($factor - 1)));

        return $gasParams;
    }

    /**
     * Randomize the exact quantity to mint when max_per_wallet > 1.
     */
    public function pickQuantity(int $maxPerWallet): int
    {
        if ($maxPerWallet <= 1) return 1;
        // Weight toward max but not always max
        return random_int((int)ceil($maxPerWallet / 2), $maxPerWallet);
    }
}
