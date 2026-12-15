<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'username',
        'biometric_user_id',
        'name',
        'email',
        'password',
        'company_id',
        'position_id',
        'job_title_registry_id',
        'direct_manager_id',
        'administration',
        'department',
        'section',
        'unit',
        'job_grade',
        'role_id',
        'individual_permissions_json',
        'phone',
        'address',
        'emergency_contact',
        'avatar',
        'basic_salary',
        'currency',
        'hire_date',
        'birth_date',
        'is_hazardous_remote_duty',
        'bus_route',
        'is_bus_supervisor',
        'is_managerial_shift',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'emergency_contact' => 'array',
            'individual_permissions_json' => 'array',
            'basic_salary' => 'decimal:2',
            'hire_date' => 'date',
            'is_bus_supervisor' => 'boolean',
            'is_hazardous_remote_duty' => 'boolean',
            'is_managerial_shift' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function jobTitleRegistry(): BelongsTo
    {
        return $this->belongsTo(JobTitleRegistry::class, 'job_title_registry_id');
    }

    public function directManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'direct_manager_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(User::class, 'direct_manager_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function userSkills(): HasMany
    {
        return $this->hasMany(UserSkill::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function medicalRecord(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(EmployeeMedicalRecord::class);
    }

    public function memos(): HasMany
    {
        return $this->hasMany(EmployeeMemo::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(PerformanceEvaluation::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->email === 'super@thebridgeco.com' || $this->role?->slug === 'super-admin' || ($this->role && $this->role->hasPermission('*'));
    }

    public function hasRole(string $roleSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        return $this->role?->slug === $roleSlug;
    }

    public function isHrAdmin(): bool
    {
        return $this->isSuperAdmin() || $this->role?->slug === 'hr-admin' || ($this->role && $this->role->hasPermission('hr.manage'));
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Check individual user overrides first
        $individualPerms = $this->individual_permissions_json ?? [];
        if (in_array('*', $individualPerms) || in_array($permission, $individualPerms)) {
            return true;
        }

        return $this->role ? $this->role->hasPermission($permission) : false;
    }

    public function getAllPermissions(): array
    {
        if ($this->isSuperAdmin()) {
            return ['*'];
        }

        $rolePerms = $this->role?->permissions_json ?? [];
        $individualPerms = $this->individual_permissions_json ?? [];

        return array_values(array_unique(array_merge($rolePerms, $individualPerms)));
    }
}
