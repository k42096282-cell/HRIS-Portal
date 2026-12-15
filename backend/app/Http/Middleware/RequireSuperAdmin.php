<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSuperAdmin
{
    /**
     * Restrict route access strictly to authenticated Super Administrators.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (!method_exists($user, 'isSuperAdmin') || !$user->isSuperAdmin()) {
            // Log security incident
            app(\App\Services\AuditLoggerService::class)->logSecurityViolation(
                reason: "Unauthorized access attempt to SuperAdmin protected resource: {$request->path()}",
                user: $user
            );

            return response()->json([
                'message' => 'Forbidden: Super Administrator credentials required.'
            ], 403);
        }

        return $next($request);
    }
}
