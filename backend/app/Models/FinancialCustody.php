<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialCustody extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'custody_number',
        'user_id',
        'company_id',
        'type',
        'total_amount',
        'current_balance',
        'currency',
        'purpose',
        'status',
        'direct_manager_id',
        'direct_manager_approved_at',
        'finance_manager_id',
        'finance_manager_approved_at',
        'disbursed_by',
        'disbursed_at',
        'closed_by',
        'closed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'direct_manager_approved_at' => 'datetime',
        'finance_manager_approved_at' => 'datetime',
        'disbursed_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function directManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'direct_manager_id');
    }

    public function financeManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finance_manager_id');
    }

    public function disbursedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function operations(): HasMany
    {
        return $this->hasMany(CustodyOperation::class, 'custody_id');
    }
}
