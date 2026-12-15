<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'created_by',
        'title',
        'summary',
        'content',
        'category',
        'priority',
        'pdf_file_url',
        'pdf_file_name',
        'image_url',
        'requires_acknowledgement',
        'published_at',
    ];

    protected $casts = [
        'requires_acknowledgement' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function reads()
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    public function readByUser(int $userId): bool
    {
        return $this->reads()->where('user_id', $userId)->exists();
    }
}
