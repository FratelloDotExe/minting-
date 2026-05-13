<?php

namespace App\Jobs;

use App\Models\Drop;
use App\Models\MintAttempt;
use App\Models\Wallet;
use App\Services\Chains\EthereumAdapter;
use App\Services\MintBot\AntiBotService;
use App\Services\MintBot\GasOptimizerService;
use App\Services\MintBot\WalletRotatorService;
use App\Services\Notifications\TelegramNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExecuteMintJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        public readonly Drop $drop,
        public readonly ?int $walletId = null,
    ) {}

    public function handle(
        EthereumAdapter      $eth,
        GasOptimizerService  $gas,
        WalletRotatorService $rotator,
        AntiBotService       $antiBot,
        TelegramNotifier     $telegram,
    ): void {
        $wallet = $this->walletId
            ? Wallet::findOrFail($this->walletId)
            : $rotator->pickRoundRobin();

        // Anti-bot: random delay before we do anything
        $antiBot->jitterDelay(200, 1500);

        $attempt = MintAttempt::create([
            'drop_id'   => $this->drop->id,
            'wallet_id' => $wallet->id,
            'status'    => 'pending',
            'quantity'  => $antiBot->pickQuantity($this->drop->max_per_wallet),
        ]);

        try {
            // Gas
            $gasParams = $gas->getParams(
                maxGweiCap: config('mintbot.eth.max_gwei', 50),
                gasLimit:   config('mintbot.eth.gas_limit', 200000),
            );
            $gasParams = $antiBot->applyGasNoise($gasParams);

            // Build + sign
            $signedTx = $eth->buildMintTx($this->drop, $wallet, $attempt->quantity, $gasParams);

            // Submit
            $txHash = $eth->sendRawTransaction($signedTx);

            $attempt->update([
                'tx_hash'        => $txHash,
                'status'         => 'submitted',
                'gas_price_gwei' => $gasParams['max_fee_gwei'],
            ]);

            $telegram->mintSubmitted($this->drop, $wallet, $txHash);

            // Wait for receipt
            $receipt = $eth->waitForReceipt($txHash);

            if ($receipt === null) {
                $attempt->update(['status' => 'pending']); // still in mempool
                return;
            }

            $attempt->update([
                'status'   => $receipt['status'],
                'gas_used' => $receipt['gas_used'],
            ]);

            if ($receipt['status'] === 'confirmed') {
                $telegram->mintConfirmed($this->drop, $wallet, $txHash);
                $wallet->increment('total_mints');
            } else {
                $telegram->mintFailed($this->drop, $wallet, $txHash, 'reverted');
                $wallet->cooldown(10);
            }

        } catch (\Throwable $e) {
            $attempt->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            $telegram->mintFailed($this->drop, $wallet, null, $e->getMessage());
            $wallet->cooldown(5);
            throw $e; // let Horizon retry
        }
    }
}
