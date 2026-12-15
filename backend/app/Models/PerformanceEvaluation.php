<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PerformanceEvaluation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'template_id',
        'direct_manager_id',
        'cycle_name',
        'status',
        'self_scores_json',
        'self_comments',
        'self_submitted_at',
        'manager_scores_json',
        'manager_notes',
        'manager_submitted_at',
        'algorithm_score',
        'algorithm_breakdown_json',
        'final_score',
        'final_grade',
        'hr_final_notes',
        'hr_calibrated_by',
        'completed_at',
    ];

    protected $casts = [
        'self_scores_json' => 'array',
        'manager_scores_json' => 'array',
        'algorithm_breakdown_json' => 'array',
        'algorithm_score' => 'decimal:2',
        'final_score' => 'decimal:2',
        'self_submitted_at' => 'datetime',
        'manager_submitted_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(PerformanceTemplate::class, 'template_id');
    }

    public function directManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'direct_manager_id');
    }

    public function hrCalibrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hr_calibrated_by');
    }
}
