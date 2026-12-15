<?php

namespace App\Policies;

use App\Models\JobDescription;
use App\Models\User;
use App\Services\AuditLoggerService;

class JobDescriptionPolicy
{
    public function __construct(
        protected AuditLoggerService $auditLogger
    ) {}

    /**
     * Programmatically enforce:
     * Non-administrative employees can ONLY view the job description associated with their exact user.position_id.
     * HR Admins and Super Admins bypass this.
     * Reject unauthorized access with 403 Forbidden and log violation in audit_logs.
     */
    public function view(User $user, JobDescription $jobDescription): bool
    {
        if ($user->isHrAdmin()) {
            return true;
        }

        if ($user->position_id && (int)$user->position_id === (int)$jobDescription->position_id) {
            return true;
        }

        // Programmatically log violation in audit_logs
        $this->auditLogger->logSecurityViolation(
            reason: "SECURITY VIOLATION: User #{$user->id} ({$user->email}) attempted to view JobDescription for position #{$jobDescription->position_id} while assigned to position #{$user->position_id}.",
            user: $user,
            targetResource: JobDescription::class,
            targetId: $jobDescription->id
        );

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isHrAdmin();
    }

    public function update(User $user, JobDescription $jobDescription): bool
    {
        return $user->isHrAdmin();
    }

    public function delete(User $user, JobDescription $jobDescription): bool
    {
        return $user->isSuperAdmin();
    }
}
