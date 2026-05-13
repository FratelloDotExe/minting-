<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'cooldown_until' => 'datetime',
        'eth_balance' => 'decimal:18',
    ];

    public function getPrivateKeyAttribute(): string
    {
        return decrypt($this->attributes['private_key_encrypted']);
    }

    public function setPrivateKeyAttribute(string $key): void
    {
        $this->attributes['private_key_encrypted'] = encrypt($key);
    }

    public function isAvailable(): bool
    {
        return $this->is_active
            && ($this->cooldown_until === null || $this->cooldown_until->isPast());
    }

    public function cooldown(int $minutes = 5): void
    {
        $this->update(['cooldown_until' => now()->addMinutes($minutes)]);
    }
}
