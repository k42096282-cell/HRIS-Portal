<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\AuditLoggerService;

class DeleteUserAction
{
    public function __construct(private AuditLoggerService $auditLogger)
    {
    }

    public function execute(User $user): bool
    {
        $user->update(['status' => 'inactive']);
        
        $user->tokens()->delete();
        
        $user->delete(); // Soft delete

        $this->auditLogger->log(
            eventType: 'USER_DELETED',
            details: 'User deactivated and deleted.',
            user: auth()->user(),
            auditableType: User::class,
            auditableId: $user->id
        );

        return true;
    }
}
