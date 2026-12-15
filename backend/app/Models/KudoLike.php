<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KudoLike extends Model
{
    protected $fillable = ['kudo_id', 'user_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kudo(): BelongsTo
    {
        return $this->belongsTo(Kudos::class, 'kudo_id');
    }
}
