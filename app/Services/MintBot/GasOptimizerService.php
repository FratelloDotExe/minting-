<?php

namespace App\Services\MintBot;

use App\Services\Chains\EthereumAdapter;

class GasOptimizerService
{
    public function __construct(private EthereumAdapter $eth) {}

    /**
     * Returns gas params respecting your cap.
     * Throws if network fee is above cap.
     */
    public function getParams(float $maxGweiCap = 50.0, int $gasLimit = 200000): array
    {
        $baseFeeWei   = hexdec($this->eth->getBaseFee());
        $baseFeeGwei  = $baseFeeWei / 1e9;

        // Priority tip: 1–3 gwei depending on urgency
        $priorityGwei = $this->suggestPriorityFee($baseFeeGwei);

        // maxFee = 2× baseFee + tip (EIP-1559 standard)
        $maxFeeGwei = ($baseFeeGwei * 2) + $priorityGwei;

        if ($maxFeeGwei > $maxGweiCap) {
            throw new \RuntimeException(
                "Gas too high: {$maxFeeGwei} gwei (cap: {$maxGweiCap})"
            );
        }

        return [
            'base_fee_gwei'    => $baseFeeGwei,
            'priority_gwei'    => $priorityGwei,
            'max_fee_gwei'     => $maxFeeGwei,
            'max_fee_wei'      => (int)($maxFeeGwei * 1e9),
            'priority_fee_wei' => (int)($priorityGwei * 1e9),
            'gas_limit'        => $gasLimit,
        ];
    }

    private function suggestPriorityFee(float $baseFeeGwei): float
    {
        // Aggressive when basefee is low, conservative when high
        return match(true) {
            $baseFeeGwei < 10  => 2.0,
            $baseFeeGwei < 30  => 1.5,
            $baseFeeGwei < 60  => 1.0,
            default            => 0.5,
        };
    }
}
