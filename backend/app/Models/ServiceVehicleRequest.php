<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceVehicleRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'request_number',
        'user_id',
        'company_id',
        'destination',
        'departure_time',
        'estimated_return_time',
        'business_purpose',
        'passengers_count',
        'vehicle_assigned',
        'driver_assigned',
        'status',
        'assigned_by',
        'assigned_at',
        'admin_notes',
    ];

    protected $casts = [
        'departure_time' => 'datetime',
        'estimated_return_time' => 'datetime',
        'assigned_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
