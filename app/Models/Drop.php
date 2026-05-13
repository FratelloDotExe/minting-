<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Drop extends Model
{
    protected $guarded = [];

    protected $casts = [
        'has_whitelist' => 'boolean',
        'mint_start_at' => 'datetime',
        'abi' => 'array',
        'mint_price' => 'decimal:18',
    ];

    public function mintAttempts(): HasMany
    {
        return $this->hasMany(MintAttempt::class);
    }

    public function isLive(): bool
    {
        return $this->status === 'live'
            && ($this->mint_start_at === null || $this->mint_start_at->isPast());
    }
}
