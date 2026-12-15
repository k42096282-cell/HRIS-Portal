<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Position extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'department_id',
        'title',
        'reports_to_position_id',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function reportsTo(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'reports_to_position_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(Position::class, 'reports_to_position_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function jobDescription(): HasOne
    {
        return $this->hasOne(JobDescription::class);
    }

    public function positionSkills(): HasMany
    {
        return $this->hasMany(PositionSkill::class);
    }
}
