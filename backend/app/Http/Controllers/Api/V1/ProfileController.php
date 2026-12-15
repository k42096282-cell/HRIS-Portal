<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Profile\UpdateUserProfileSelfAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(
        protected UpdateUserProfileSelfAction $updateUserProfileSelfAction
    ) {}

    /**
     * Get Current Profile
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load(['company', 'position.department', 'role']);

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Update Current Profile (Guarded Against Locked Administrative Fields)
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        // Security check: Check if user attempted to tamper with locked fields
        $lockedFields = ['employee_id', 'basic_salary', 'hire_date', 'position_id', 'company_id', 'email'];
        foreach ($lockedFields as $field) {
            if ($request->has($field) && $request->input($field) != $user->{$field}) {
                abort(403, "Modification of locked field [{$field}] is prohibited. Contact HR Administration.");
            }
        }

        $updated = $this->updateUserProfileSelfAction->execute($user, $request->validated());

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => new UserResource($updated->load(['company', 'position.department', 'role'])),
        ]);
    }
}
