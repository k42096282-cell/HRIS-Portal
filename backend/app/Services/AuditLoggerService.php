<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Repositories\Contracts\AuditLogRepositoryInterface;
use Illuminate\Http\Request;

class AuditLoggerService
{
    public function __construct(
        protected AuditLogRepositoryInterface $auditLogRepository
    ) {}

    /**
     * Unified log() — works with BOTH call styles:
     *   Legacy:   log($user, 'EVENT_TYPE', "details string")
     *   Named:    log(eventType: 'EVENT_TYPE', user: $user, details: "...")
     *   Positional: log('EVENT_TYPE', $user, 'AuditableType', 123, [], [], "details")
     */
    public function log(
        string|User|null $eventType = null,
        string|User|null $user = null,
        ?string $auditableType = null,
        ?int $auditableId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $details = null,
        ?Request $request = null
    ): AuditLog {
        // Detect legacy positional call: log($userObject, $eventTypeString, $detailsString)
        if ($eventType instanceof User) {
            $resolvedUser      = $eventType;
            $resolvedEventType = is_string($user) ? $user : 'UNKNOWN';
            $resolvedDetails   = is_string($auditableType) ? $auditableType : $details;
            $resolvedType      = null;
            $resolvedId        = null;
        } else {
            $resolvedEventType = $eventType ?? 'UNKNOWN';
            $resolvedUser      = $user instanceof User ? $user : null;
            $resolvedType      = $auditableType;
            $resolvedId        = $auditableId;
            $resolvedDetails   = $details;
        }

        $ip        = $request ? $request->ip() : request()->ip();
        $userAgent = $request ? $request->userAgent() : request()->userAgent();

        return $this->auditLogRepository->log([
            'user_id'        => $resolvedUser?->id ?? auth('sanctum')->id() ?? auth()->id(),
            'event_type'     => $resolvedEventType,
            'auditable_type' => $resolvedType ?? null,
            'auditable_id'   => $resolvedId ?? null,
            'ip_address'     => $ip,
            'user_agent'     => $userAgent,
            'old_values'     => $oldValues,
            'new_values'     => $newValues,
            'details'        => $resolvedDetails,
        ]);
    }

    public function logSecurityViolation(
        string $reason,
        ?User $user = null,
        ?string $targetResource = null,
        ?int $targetId = null
    ): AuditLog {
        return $this->log(
            eventType: 'SECURITY_VIOLATION',
            user: $user,
            auditableType: $targetResource,
            auditableId: $targetId,
            details: $reason
        );
    }
}
