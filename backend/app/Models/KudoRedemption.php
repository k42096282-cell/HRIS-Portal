<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KudoRedemption extends Model
{
    protected $fillable = [
        'user_id',
        'tier',
        'points_spent',
        'cash_amount_syp',
        'status',
        'processed_at',
    ];

    protected $casts = [
        'points_spent' => 'integer',
        'cash_amount_syp' => 'decimal:2',
        'processed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
