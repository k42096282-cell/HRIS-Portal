<?php

namespace App\Http\Controllers;

use App\Actions\Rbac\UpdateRolePermissionsAction;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleRbacController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Role::all());
    }

    public function updatePermissions(Request $request, Role $role, UpdateRolePermissionsAction $action): JsonResponse
    {
        $validated = $request->validate([
            'permissions' => 'nullable|array',
            'permissions_json' => 'nullable|array',
        ]);

        $permissions = $validated['permissions'] ?? $validated['permissions_json'] ?? [];
        $updatedRole = $action->execute($role, $permissions, $request->user()?->id);

        return response()->json([
            'message' => 'Role permissions updated successfully.',
            'role' => $updatedRole,
        ]);
    }
}