<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\AdminUpdateUserRequest;
use App\Http\Requests\Users\AdminResetPasswordRequest;
use App\Actions\Users\StoreUserAction;
use App\Actions\Users\AdminUpdateUserAction;
use App\Actions\Users\DeleteUserAction;
use App\Actions\Users\AdminResetPasswordAction;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeUserManage($request);

        $query = User::with([
            'company:id,name',
            'position:id,title,department_id',
            'position.department:id,name',
            'role:id,name',
            'directManager:id,name,employee_id',
            'jobTitleRegistry:id,job_title_en,job_title_ar'
        ]);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->input('company_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->input('role_id'));
        }

        $users = $query->paginate(20);

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request, StoreUserAction $action)
    {
        $user = $action->execute($request->validated());
        return response()->json(new UserResource($user), 201);
    }

    public function show(Request $request, User $user)
    {
        $this->authorizeUserManage($request);
        
        $user->load(['company', 'position.department', 'role', 'directManager', 'jobTitleRegistry']);
        return new UserResource($user);
    }

    public function update(AdminUpdateUserRequest $request, User $user, AdminUpdateUserAction $action)
    {
        $updatedUser = $action->execute($user, $request->validated());
        return response()->json(new UserResource($updatedUser), 200);
    }

    public function destroy(Request $request, User $user, DeleteUserAction $action)
    {
        // Super Admin only
        if (!$request->user() || !$request->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }

        $action->execute($user);
        return response()->json(null, 204);
    }

    public function resetPassword(AdminResetPasswordRequest $request, User $user, AdminResetPasswordAction $action)
    {
        $result = $action->execute($user, $request->input('password'));
        
        return response()->json([
            'message' => 'Password reset successfully',
            'temporary_password' => $result['temporary_password']
        ], 200);
    }

    private function authorizeUserManage(Request $request)
    {
        $user = $request->user();
        if (!$user || !($user->isSuperAdmin() || $user->isHrAdmin())) {
            abort(403, 'Unauthorized');
        }
    }
}
