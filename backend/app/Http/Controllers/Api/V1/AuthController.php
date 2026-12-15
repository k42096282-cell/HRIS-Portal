<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\AuthenticateUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuditLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        protected AuthenticateUserAction $authenticateUserAction,
        protected AuditLoggerService $auditLogger
    ) {}

    /**
     * User Login (supports email or employee_id)
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authenticateUserAction->execute(
            loginIdentifier: $request->input('identifier'),
            password: $request->input('password'),
            deviceName: $request->input('device_name', 'portal_web_spa')
        );

        // Strict isolation: Super Admin cannot log in from the public employee portal
        if ($result['user']->isSuperAdmin()) {
            $result['user']->tokens()->where('name', $request->input('device_name', 'portal_web_spa'))->delete();
            return response()->json([
                'message' => 'بيانات الدخول غير صحيحة أو غير مصرح بها من هذه البوابة.',
            ], 403);
        }

        return response()->json([
            'message' => 'Authenticated successfully.',
            'access_token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => new UserResource($result['user']->load(['company', 'position.department', 'role'])),
        ]);
    }

    /**
     * Isolated Super Admin Gate Login
     */
    public function superAdminLogin(LoginRequest $request): JsonResponse
    {
        $result = $this->authenticateUserAction->execute(
            loginIdentifier: $request->input('identifier'),
            password: $request->input('password'),
            deviceName: $request->input('device_name', 'super_admin_gate')
        );

        if (!$result['user']->isSuperAdmin()) {
            $result['user']->tokens()->where('name', $request->input('device_name', 'super_admin_gate'))->delete();
            return response()->json([
                'message' => 'غير مصرح: هذه البوابة مخصصة لمدير النظام الأعلى فقط.',
            ], 403);
        }

        return response()->json([
            'message' => 'Authenticated successfully.',
            'access_token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => new UserResource($result['user']->load(['company', 'position.department', 'role'])),
        ]);
    }

    /**
     * Authenticated User Profile
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['company', 'position.department', 'role']);

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    /**
     * User Logout (Revoke Current Token)
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            $user->currentAccessToken()->delete();

            $this->auditLogger->log(
                eventType: 'AUTH_LOGOUT',
                user: $user,
                details: "User {$user->email} logged out successfully."
            );
        }

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }
}
