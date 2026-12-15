<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialAdvance extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'company_id',
        'requested_amount',
        'approved_amount',
        'currency',
        'installments_count',
        'monthly_installment',
        'start_deduction_month',
        'reason',
        'status',
        'manager_approved_by',
        'manager_approved_at',
        'dept_manager_approved_by',
        'dept_manager_approved_at',
        'hr_approved_by',
        'hr_approved_at',
        'payment_voucher_no',
        'payment_voucher_issued_at',
        'treasury_notified_at',
        'approved_by',
    ];

    protected $casts = [
        'requested_amount' => 'decimal:2',
        'approved_amount' => 'decimal:2',
        'monthly_installment' => 'decimal:2',
        'manager_approved_at' => 'datetime',
        'dept_manager_approved_at' => 'datetime',
        'hr_approved_at' => 'datetime',
        'payment_voucher_issued_at' => 'datetime',
        'treasury_notified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function managerApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_approved_by');
    }

    public function deptManagerApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dept_manager_approved_by');
    }

    public function hrApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hr_approved_by');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
