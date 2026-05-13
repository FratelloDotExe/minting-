<?php

namespace App\Services\Notifications;

use App\Models\Drop;
use App\Models\Wallet;
use Illuminate\Support\Facades\Http;

class TelegramNotifier
{
    private string $apiUrl;
    private string $chatId;

    public function __construct()
    {
        $this->apiUrl = 'https://api.telegram.org/bot' . config('mintbot.telegram.token');
        $this->chatId = config('mintbot.telegram.chat_id') ?? '';
    }

    public function mintSubmitted(Drop $drop, Wallet $wallet, string $txHash): void
    {
        $this->send(
            "⚡ *Mint submitted*\n" .
            "Drop: `{$drop->name}`\n" .
            "Wallet: `{$wallet->address}`\n" .
            "Tx: [view on Etherscan](https://etherscan.io/tx/{$txHash})"
        );
    }

    public function mintConfirmed(Drop $drop, Wallet $wallet, string $txHash): void
    {
        $this->send(
            "✅ *Mint confirmed!*\n" .
            "Drop: `{$drop->name}`\n" .
            "Tx: [view on Etherscan](https://etherscan.io/tx/{$txHash})"
        );
    }

    public function mintFailed(Drop $drop, Wallet $wallet, ?string $txHash, string $reason): void
    {
        $this->send(
            "❌ *Mint failed*\n" .
            "Drop: `{$drop->name}`\n" .
            "Reason: `{$reason}`" .
            ($txHash ? "\nTx: [view on Etherscan](https://etherscan.io/tx/{$txHash})" : '')
        );
    }

    public function gasSpike(float $currentGwei, float $capGwei): void
    {
        $this->send("⚠️ *Gas spike* — {$currentGwei} gwei (cap: {$capGwei}). Mint paused.");
    }

    private function send(string $text): void
    {
        if (empty($this->chatId)) return;
        
        Http::post("{$this->apiUrl}/sendMessage", [
            'chat_id'    => $this->chatId,
            'text'       => $text,
            'parse_mode' => 'Markdown',
        ]);
    }
}
