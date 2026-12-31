<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BiometricDevice extends Model
{
    protected $fillable = [
        'serial_number',
        'name',
        'location',
        'is_active',
        'last_seen_at',
        'last_ip',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_seen_at' => 'datetime',
    ];

    public function rawLogs(): HasMany
    {
        return $this->hasMany(BiometricRawLog::class);
    }
}
