<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrgChart extends Model
{
    use HasFactory;

    protected $table = 'org_charts';

    protected $fillable = [
        'company_id',
        'file_name',
        'file_url',
        'nodes_json',
        'edges_json',
        'is_active',
    ];

    protected $casts = [
        'nodes_json' => 'array',
        'edges_json' => 'array',
        'is_active'  => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
