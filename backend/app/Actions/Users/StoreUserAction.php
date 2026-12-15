<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Support\Facades\Hash;

class StoreUserAction
{
    public function __construct(private AuditLoggerService $auditLogger)
    {
    }

    public function execute(array $data): User
    {
        $data['password'] = Hash::make($data['password']);
        $data['currency'] = $data['currency'] ?? 'USD';
        
        $role = \App\Models\Role::find($data['role_id']);
        
        $individualPerms = $data['individual_permissions_json'] ?? [];
        if ($role && !in_array($role->slug, ['super-admin', 'hr-admin'])) {
            $individualPerms = array_unique(array_merge($individualPerms, \Database\Seeders\DatabaseSeeder::UNIVERSAL_EMPLOYEE_PERMISSIONS));
        }
        
        $data['individual_permissions_json'] = empty($individualPerms) ? null : array_values($individualPerms);

        $user = User::create($data);

        $this->auditLogger->log(
            eventType: 'USER_CREATED',
            details: 'User created successfully.',
            user: auth()->user() ?? $user, // Actually let's just pass null for user so it uses auth
            auditableType: User::class,
            auditableId: $user->id,
            newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'employee_id' => $user->employee_id,
                'company_id' => $user->company_id,
                'position_id' => $user->position_id,
                'role_id' => $user->role_id,
            ]
        );

        $user->load(['role', 'company', 'position']);

        return $user;
    }
}
