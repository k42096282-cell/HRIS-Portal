<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobDescription extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'position_id',
        'content_markdown',
        'key_responsibilities',
        'required_skills',
        'file_url',
        'file_name',
        'form_schema_json',
    ];

    protected $casts = [
        'key_responsibilities' => 'array',
        'required_skills' => 'array',
        'form_schema_json' => 'array',
    ];

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }
}
