<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BiometricRawLog extends Model
{
    protected $fillable = [
        'biometric_device_id',
        'pin',
        'user_id',
        'punched_at',
        'verify_mode',
        'status_code',
        'processed',
        'note',
    ];

    protected $casts = [
        'punched_at' => 'datetime',
        'processed' => 'boolean',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(BiometricDevice::class, 'biometric_device_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
