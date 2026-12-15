<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\AuditLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Laravel\Sanctum\PersonalAccessToken;

class SessionManagementController extends Controller
{
    public function __construct(private AuditLoggerService $audit) {}

    /**
     * GET /api/v1/admin/sessions
     * List all active user sessions with device / token info
     */
    public function index(Request $request): JsonResponse
    {
        $tokens = PersonalAccessToken::with('tokenable')
            ->orderByDesc('last_used_at')
            ->get()
            ->map(function ($token) use ($request) {
                return [
                    'id' => $token->id,
                    'user_id' => $token->tokenable_id,
                    'user_name' => $token->tokenable?->name ?? 'Unknown',
                    'user_email' => $token->tokenable?->email ?? 'Unknown',
                    'employee_id' => $token->tokenable?->employee_id ?? null,
                    'token_name' => $token->name,
                    'created_at' => $token->created_at?->toIso8601String(),
                    'last_used_at' => $token->last_used_at?->toIso8601String(),
                    'last_used_at_human' => $token->last_used_at?->diffForHumans() ?? 'Never',
                    'is_current_session' => $request->user()->currentAccessToken()?->id === $token->id,
                ];
            });

        return response()->json([
            'data' => $tokens,
            'total' => $tokens->count(),
        ]);
    }

    /**
     * POST /api/v1/admin/sessions/{id}/revoke
     * Revoke a specific session token
     */
    public function revoke(Request $request, int $id): JsonResponse
    {
        $token = PersonalAccessToken::findOrFail($id);

        // Disallow revoking own session via this admin endpoint
        if ($request->user()->currentAccessToken()?->id === $token->id) {
            return response()->json([
                'error' => 'Cannot revoke your own active session through this endpoint. Use logout instead.'
            ], 422);
        }

        $revokedUser = $token->tokenable;
        $token->delete();

        $this->audit->log(
            eventType: 'SESSION_REVOKED_BY_ADMIN',
            user: $request->user(),
            details: "Admin {$request->user()->name} revoked session #{$id} for user {$revokedUser?->name} ({$revokedUser?->employee_id})",
            auditableType: 'PersonalAccessToken',
            auditableId: $id,
        );

        return response()->json([
            'message' => 'Session revoked successfully. The user has been logged out.',
            'revoked_user' => $revokedUser?->name,
        ]);
    }

    /**
     * POST /api/v1/admin/sessions/revoke-all/{userId}
     * Revoke ALL sessions for a specific user
     */
    public function revokeAllForUser(Request $request, int $userId): JsonResponse
    {
        $count = PersonalAccessToken::where('tokenable_id', $userId)
            ->where('tokenable_type', 'App\\Models\\User')
            ->delete();

        $this->audit->log(
            eventType: 'ALL_SESSIONS_REVOKED_BY_ADMIN',
            user: $request->user(),
            details: "Admin {$request->user()->name} revoked all {$count} sessions for user ID #{$userId}",
            auditableType: 'User',
            auditableId: $userId,
        );

        return response()->json([
            'message' => "All {$count} sessions revoked successfully.",
            'revoked_count' => $count,
        ]);
    }
}
