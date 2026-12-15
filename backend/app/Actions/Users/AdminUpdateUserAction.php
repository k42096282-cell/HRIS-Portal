<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Support\Facades\Hash;

class AdminUpdateUserAction
{
    public function __construct(private AuditLoggerService $auditLogger)
    {
    }

    public function execute(User $user, array $data): User
    {
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $oldValues = $user->only(array_keys($data));
        
        $user->update($data);

        $newValues = $user->only(array_keys($data));

        $this->auditLogger->log(
            eventType: 'USER_UPDATED',
            details: 'User updated by admin.',
            user: auth()->user(),
            auditableType: User::class,
            auditableId: $user->id,
            oldValues: $oldValues,
            newValues: $newValues
        );

        $user->load(['role', 'company', 'position']);

        return $user;
    }
}
