<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustodyOperation extends Model
{
    protected $fillable = [
        'custody_id',
        'user_id',
        'operation_number',
        'operation_type',
        'amount',
        'new_limit',
        'description',
        'invoices_json',
        'status',
        'manager_id',
        'manager_approved_at',
        'finance_manager_id',
        'finance_manager_approved_at',
        'processed_by',
        'processed_at',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'new_limit' => 'decimal:2',
        'invoices_json' => 'array',
        'manager_approved_at' => 'datetime',
        'finance_manager_approved_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    public function custody(): BelongsTo
    {
        return $this->belongsTo(FinancialCustody::class, 'custody_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function financeManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finance_manager_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
