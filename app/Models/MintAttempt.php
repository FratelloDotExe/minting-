<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MintAttempt extends Model
{
    protected $guarded = [];

    public function drop(): BelongsTo
    {
        return $this->belongsTo(Drop::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }
}
