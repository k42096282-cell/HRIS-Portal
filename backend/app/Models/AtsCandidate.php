<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtsCandidate extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'position_applied',
        'resume_url',
        'source',
        'status',
        'metadata_json',
        'converted_user_id',
        'converted_at',
    ];

    protected $casts = [
        'metadata_json' => 'array',
        'converted_at' => 'datetime',
    ];

    public function convertedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_user_id');
    }
}
