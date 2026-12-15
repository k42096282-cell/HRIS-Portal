<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\AuditLoggerService;

class CheckPermission
{
    protected $auditLogger;

    public function __construct(AuditLoggerService $auditLogger)
    {
        $this->auditLogger = $auditLogger;
    }

    public function handle(Request $request, Closure $next, $permission)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return $next($request);
        }

        $permissions = preg_split('/[,|]/', $permission);
        $hasPermission = false;

        foreach ($permissions as $p) {
            $p = trim($p);
            if (empty($p)) continue;
            
            if (method_exists($user, 'hasPermission') && $user->hasPermission($p)) {
                $hasPermission = true;
                break;
            } elseif ($user->role && method_exists($user->role, 'hasPermission') && $user->role->hasPermission($p)) {
                $hasPermission = true;
                break;
            }
        }

        if ($hasPermission) {
            return $next($request);
        }

        $this->auditLogger->logSecurityViolation("Access Denied: Missing permission [{$permission}] for route {$request->path()}", $user);

        return response()->json(['message' => "Access Denied: Missing permission [{$permission}]."], 403);
    }
}
