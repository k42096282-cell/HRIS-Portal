<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Overtime extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'company_id',
        'submitted_by',
        'overtime_date',
        'hours',
        'reason',
        'status',
        'manager_id',
        'manager_approved_at',
        'higher_manager_id',
        'higher_manager_approved_at',
        'hr_id',
        'hr_approved_at',
        'compensation_type',
        'cash_amount',
        'leave_days_added',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'overtime_date' => 'date',
            'hours' => 'decimal:2',
            'cash_amount' => 'decimal:2',
            'leave_days_added' => 'decimal:2',
            'manager_approved_at' => 'datetime',
            'higher_manager_approved_at' => 'datetime',
            'hr_approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function higherManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'higher_manager_id');
    }

    public function hr(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hr_id');
    }
}
