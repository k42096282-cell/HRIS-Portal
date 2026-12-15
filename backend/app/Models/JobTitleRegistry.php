<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobTitleRegistry extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'job_titles_registry';

    protected $fillable = [
        'company_id',
        'job_title_ar',
        'job_title_en',
        'division',
        'department',
        'section',
        'unit',
        'job_level',
        'default_direct_manager_title_id',
        'position_id',
        'jd_file_url',
        'jd_file_name',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function defaultManagerTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitleRegistry::class, 'default_direct_manager_title_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }
}
