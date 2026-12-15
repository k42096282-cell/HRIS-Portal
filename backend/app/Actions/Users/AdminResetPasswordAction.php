<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminResetPasswordAction
{
    public function __construct(private AuditLoggerService $auditLogger)
    {
    }

    public function execute(User $user, ?string $password = null): array
    {
        $tempPassword = $password ?? Str::random(12);
        
        $user->update([
            'password' => Hash::make($tempPassword)
        ]);

        $user->tokens()->delete();

        $this->auditLogger->log(
            eventType: 'PASSWORD_RESET_BY_ADMIN',
            details: 'Password reset by admin. Tokens revoked.',
            user: auth()->user(),
            auditableType: User::class,
            auditableId: $user->id
        );

        return [
            'user' => $user,
            'temporary_password' => $tempPassword
        ];
    }
}
