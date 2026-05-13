<?php

return [
    'eth' => [
        'rpc_url'   => env('ETH_RPC_URL'),    // Alchemy: https://eth-mainnet.g.alchemy.com/v2/KEY
        'chain_id'  => env('ETH_CHAIN_ID', 1), // 1=mainnet, 11155111=sepolia
        'max_gwei'  => env('ETH_MAX_GWEI', 50),
        'gas_limit' => env('ETH_GAS_LIMIT', 200000),
    ],
    'telegram' => [
        'token'   => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
    ],
];
