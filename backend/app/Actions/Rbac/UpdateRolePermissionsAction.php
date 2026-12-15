<?php

namespace App\Actions\Rbac;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLoggerService;

class UpdateRolePermissionsAction
{
    public function __construct(protected AuditLoggerService $logger) {}

    public function execute(Role $role, array $permissions, ?int $adminId = null): Role
    {
        $oldPermissions = $role->permissions_json;
        $role->update(["permissions_json" => $permissions]);

        $admin = $adminId ? User::find($adminId) : auth()->user();

        $this->logger->log(
            eventType: 'ROLE_PERMISSIONS_MUTATED',
            user: $admin,
            auditableType: Role::class,
            auditableId: $role->id,
            oldValues: ['permissions_json' => $oldPermissions],
            newValues: ['permissions_json' => $permissions],
            details: "Permissions updated for role [{$role->slug}]."
        );

        return $role;
    }
}