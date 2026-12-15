<?php

namespace App\Policies;

use App\Models\User;
use App\Services\AuditLoggerService;

class UserProfilePolicy
{
    public function __construct(
        protected AuditLoggerService $auditLogger
    ) {}

    public function view(User $authenticatedUser, User $targetUser): bool
    {
        // Admin or same company employee or self
        return $authenticatedUser->isHrAdmin()
            || $authenticatedUser->id === $targetUser->id
            || $authenticatedUser->company_id === $targetUser->company_id;
    }

    /**
     * Non-admin users are blocked from updating protected profile fields:
     * (employee_id, basic_salary, hire_date, position_id, company_id, email).
     */
    public function update(User $authenticatedUser, User $targetUser): bool
    {
        // Users can update their own self-service profile
        if ($authenticatedUser->id === $targetUser->id) {
            return true;
        }

        // HR Admin / Super Admin can manage other users
        return $authenticatedUser->isHrAdmin();
    }

    /**
     * Validates if the authenticated user has permission to modify administrative locked fields.
     */
    public function updateLockedFields(User $authenticatedUser): bool
    {
        if ($authenticatedUser->isHrAdmin()) {
            return true;
        }

        $this->auditLogger->logSecurityViolation(
            reason: "SECURITY VIOLATION: User #{$authenticatedUser->id} attempted to alter administrative locked profile fields.",
            user: $authenticatedUser,
            targetResource: User::class,
            targetId: $authenticatedUser->id
        );

        return false;
    }
}
