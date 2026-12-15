<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeMemo extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_no',
        'user_id',
        'issued_by',
        'memo_type',
        'subject',
        'content',
        'issue_date',
        'severity',
        'file_url',
        'file_name',
        'requires_acknowledgment',
        'acknowledged_at',
        'employee_response',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'requires_acknowledgment' => 'boolean',
        'acknowledged_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
