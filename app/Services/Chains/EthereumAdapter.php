<?php

namespace App\Services\Chains;

use Web3\Web3;
use Web3\Contract;
use Web3\Utils;
use Web3p\EthereumTx\Transaction;
use App\Models\Drop;
use App\Models\Wallet;
use Exception;

class EthereumAdapter
{
    private Web3 $web3;
    private string $rpcUrl;

    public function __construct()
    {
        $this->rpcUrl = config('mintbot.eth.rpc_url'); // Alchemy or Infura
        $this->web3 = new Web3($this->rpcUrl);
    }

    public function getBalance(string $address): string
    {
        $balance = null;
        $this->web3->eth->getBalance($address, 'latest', function ($err, $result) use (&$balance) {
            if ($err) throw new Exception($err->getMessage());
            $balance = Utils::fromWei($result->toString(), 'ether');
        });
        return $balance;
    }

    public function getNonce(string $address): int
    {
        $nonce = null;
        $this->web3->eth->getTransactionCount($address, 'latest', function ($err, $result) use (&$nonce) {
            if ($err) throw new Exception($err->getMessage());
            $nonce = hexdec($result->toString());
        });
        return $nonce;
    }

    public function getBaseFee(): string
    {
        $baseFee = null;
        $this->web3->eth->getBlockByNumber('latest', false, function ($err, $block) use (&$baseFee) {
            if ($err) throw new Exception($err->getMessage());
            $baseFee = $block->baseFeePerGas;
        });
        return $baseFee;
    }

    /**
     * Build and sign a mint transaction (EIP-1559).
     */
    public function buildMintTx(Drop $drop, Wallet $wallet, int $quantity, array $gasParams): string
    {
        $contract = new Contract($this->rpcUrl, $drop->abi ?? $this->defaultMintAbi());

        // Encode calldata
        $calldata = null;
        $contract->at($drop->contract_address)->getData(
            $drop->mint_function,
            $quantity,
            function ($err, $data) use (&$calldata) {
                if ($err) throw new Exception($err->getMessage());
                $calldata = $data;
            }
        );

        $valueWei = bcmul(
            (string)($drop->mint_price * $quantity),
            bcpow('10', '18')
        );

        $tx = new Transaction([
            'nonce'                 => '0x' . dechex($this->getNonce($wallet->address)),
            'maxFeePerGas'          => '0x' . dechex($gasParams['max_fee_wei']),
            'maxPriorityFeePerGas'  => '0x' . dechex($gasParams['priority_fee_wei']),
            'gas'                   => '0x' . dechex($gasParams['gas_limit']),
            'to'                    => $drop->contract_address,
            'value'                 => '0x' . dechex((int)$valueWei),
            'data'                  => '0x' . ltrim($calldata, '0x'),
            'chainId'               => config('mintbot.eth.chain_id', 1),
            'type'                  => '0x2', // EIP-1559
        ]);

        $privateKey = ltrim($wallet->private_key, '0x');
        return '0x' . $tx->sign($privateKey);
    }

    /**
     * Submit signed tx and return hash.
     */
    public function sendRawTransaction(string $signedTx): string
    {
        $txHash = null;
        $this->web3->eth->sendRawTransaction($signedTx, function ($err, $hash) use (&$txHash) {
            if ($err) throw new Exception($err->getMessage());
            $txHash = $hash;
        });
        return $txHash;
    }

    /**
     * Poll for receipt (up to $maxAttempts × 3s).
     */
    public function waitForReceipt(string $txHash, int $maxAttempts = 20): ?array
    {
        for ($i = 0; $i < $maxAttempts; $i++) {
            $receipt = null;
            $this->web3->eth->getTransactionReceipt($txHash, function ($err, $r) use (&$receipt) {
                $receipt = $r;
            });

            if ($receipt !== null) {
                return [
                    'status'   => hexdec($receipt->status) === 1 ? 'confirmed' : 'reverted',
                    'gas_used' => hexdec($receipt->gasUsed),
                    'block'    => hexdec($receipt->blockNumber),
                ];
            }

            sleep(3);
        }
        return null;
    }

    private function defaultMintAbi(): array
    {
        return [[
            'name'    => 'mint',
            'type'    => 'function',
            'inputs'  => [['name' => 'quantity', 'type' => 'uint256']],
            'outputs' => [],
        ]];
    }
}
