<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusDelayReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'reported_by',
        'date',
        'route_name',
        'delay_minutes',
        'reason',
        'affected_user_ids',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'affected_user_ids' => 'array',
            'date' => 'date',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
