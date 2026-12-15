<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IntegrationSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider',
        'label',
        'config_json',
        'status',
        'last_tested_at',
        'last_test_result',
    ];

    protected $casts = [
        'config_json' => 'array',
        'last_tested_at' => 'datetime',
    ];

    public function getConfigValue(string $key, mixed $default = null): mixed
    {
        return $this->config_json[$key] ?? $default;
    }
}
