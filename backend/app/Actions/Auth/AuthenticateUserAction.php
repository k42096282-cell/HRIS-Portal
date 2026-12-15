<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\AuditLoggerService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthenticateUserAction
{
    public function __construct(
        protected UserRepositoryInterface $userRepository,
        protected AuditLoggerService $auditLogger
    ) {}

    public function execute(string $loginIdentifier, string $password, ?string $deviceName = 'auth_token'): array
    {
        // Allow login by employee_id, username, or email
        if (filter_var($loginIdentifier, FILTER_VALIDATE_EMAIL)) {
            $user = $this->userRepository->findByEmail($loginIdentifier);
        } else {
            $user = $this->userRepository->findByEmployeeId($loginIdentifier)
                ?: $this->userRepository->findByUsername($loginIdentifier);
        }

        if (!$user || !Hash::check($password, $user->password)) {
            $this->auditLogger->log(
                eventType: 'AUTH_FAILED_ATTEMPT',
                user: $user,
                details: "Failed login attempt for identifier: {$loginIdentifier}"
            );

            throw ValidationException::withMessages([
                'identifier' => [__('auth.failed')],
            ]);
        }

        if ($user->status !== 'active' && $user->status !== 'probation') {
            $this->auditLogger->logSecurityViolation(
                reason: "Suspended or terminated user tried to log in: {$user->email}",
                user: $user
            );

            throw ValidationException::withMessages([
                'identifier' => ['Your account is inactive or suspended. Please contact HR.'],
            ]);
        }

        // Revoke prior tokens if desired or create a new token
        $token = $user->createToken($deviceName ?? 'auth_token')->plainTextToken;

        $this->auditLogger->log(
            eventType: 'AUTH_LOGIN_SUCCESS',
            user: $user,
            details: "User {$user->email} logged in successfully via Sanctum"
        );

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}
