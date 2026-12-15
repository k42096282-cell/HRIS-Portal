<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'sender_id',
        'type',
        'category',
        'priority',
        'title',
        'message',
        'action_url',
        'requires_action',
        'action_type',
        'target_type',
        'target_id',
        'action_status',
        'metadata',
        'read_at',
        'actioned_at',
        'expires_at',
    ];

    protected $casts = [
        'requires_action' => 'boolean',
        'metadata' => 'array',
        'read_at' => 'datetime',
        'actioned_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
