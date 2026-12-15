<?php

namespace App\Actions\Profile;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\AuditLoggerService;
use Illuminate\Support\Facades\Hash;

class UpdateUserProfileSelfAction
{
    public function __construct(
        protected UserRepositoryInterface $userRepository,
        protected AuditLoggerService $auditLogger
    ) {}

    public function execute(User $user, array $validatedData): User
    {
        // Strictly sanitize: Only self-editable fields are allowed
        $allowedFields = ['phone', 'address', 'emergency_contact', 'avatar', 'password'];
        $payload = array_intersect_key($validatedData, array_flip($allowedFields));

        if (isset($payload['password']) && !empty($payload['password'])) {
            $payload['password'] = Hash::make($payload['password']);
        } else {
            unset($payload['password']);
        }

        $oldValues = $user->only(['phone', 'address', 'avatar']);
        $updatedUser = $this->userRepository->update($user, $payload);
        $newValues = $updatedUser->only(['phone', 'address', 'avatar']);

        $this->auditLogger->log(
            eventType: 'PROFILE_SELF_UPDATED',
            user: $updatedUser,
            auditableType: User::class,
            auditableId: $updatedUser->id,
            oldValues: $oldValues,
            newValues: $newValues,
            details: "User updated their self-service profile fields."
        );

        return $updatedUser;
    }
}
