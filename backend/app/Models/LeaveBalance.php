<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveBalance extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'year',
        'leave_type',
        'allocated_days',
        'used_days',
        'pending_days',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
