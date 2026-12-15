<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resignation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'company_id',
        'notice_date',
        'requested_last_working_day',
        'approved_last_working_day',
        'reason',
        'clearance_checklist_json',
        'assets_returned_json',
        'assets_confirmed_at',
        'eosg_amount',
        'status',
    ];

    protected $casts = [
        'clearance_checklist_json' => 'array',
        'assets_returned_json' => 'array',
        'assets_confirmed_at' => 'datetime',
        'eosg_amount' => 'decimal:2',
        'notice_date' => 'date',
        'requested_last_working_day' => 'date',
        'approved_last_working_day' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
