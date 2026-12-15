<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kudos extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kudos';

    protected $fillable = [
        'sender_id',
        'receiver_id',
        'company_id',
        'core_value',
        'category',
        'points',
        'likes_count',
        'team_members_json',
        'badge_type',
        'image_url',
        'message',
    ];

    protected $casts = [
        'team_members_json' => 'array',
        'points' => 'integer',
        'likes_count' => 'integer',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(KudoLike::class, 'kudo_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(KudoComment::class, 'kudo_id');
    }
}
