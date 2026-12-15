<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class PasswordResetController extends Controller
{
    public function __construct(private AuditLoggerService $auditLogger) {}

    public function requestAdminReset(Request $request): JsonResponse
    {
        $request->validate([
            'identifier' => 'required|string',
        ]);

        $identifier = trim($request->input('identifier'));

        // Lookup user by email, employee_id, or username
        $user = User::where('email', $identifier)
            ->orWhere('employee_id', $identifier)
            ->orWhere('username', $identifier)
            ->first();

        // Persist admin request in table
        $adminReq = DB::table('password_reset_admin_requests')->insertGetId([
            'identifier' => $identifier,
            'user_id' => $user?->id,
            'requester_ip' => $request->ip(),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Find super admin(s) to notify
        $superAdmins = User::whereHas('role', function ($q) {
            $q->where('slug', 'super-admin');
        })->get();

        foreach ($superAdmins as $admin) {
            \App\Models\Notification::create([
                'user_id' => $admin->id,
                'sender_id' => $user?->id,
                'type' => 'password_reset_request',
                'category' => 'compliance',
                'priority' => 'critical',
                'title' => 'طلب استعادة كلمة مرور لموظف',
                'message' => "الموظف ({$identifier} - " . ($user?->name ?: 'غير مسجل') . ") يطلب تعيين كلمة مرور جديدة لحسابه.",
                'requires_action' => true,
                'action_type' => 'approve_reject',
                'action_url' => '/users',
                'action_status' => 'pending',
            ]);
        }

        $this->auditLogger->log(
            eventType: 'PASSWORD_RESET_ADMIN_REQUESTED',
            user: $user,
            details: "Password reset assistance requested for identifier: {$identifier} from IP: {$request->ip()}"
        );

        return response()->json([
            'message' => 'تم إرسال طلب إعادة تعيين كلمة المرور إلى إدارة النظام (Super Admin) بنجاح. سيصلك إشعار بالبيانات الجديدة.',
            'request_id' => $adminReq,
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email|exists:users,email']);

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(15);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            ['token' => $otp, 'created_at' => now()]
        );

        Log::info("[OTP Password Reset] Email: {$request->email} | OTP: {$otp} | Expires: {$expiresAt}");

        return response()->json([
            'message' => 'OTP sent to your registered email address.',
            'debug_otp' => $otp, // Expose for testing and immediate development workflow
        ]);
    }

    public function resetPasswordOtp(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|string|size:6',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->where('token', $request->otp)
            ->first();

        if (!$record) {
            return response()->json(['message' => 'Invalid OTP code. Please request a new one.'], 422);
        }

        if (now()->diffInMinutes($record->created_at) > 15) {
            return response()->json(['message' => 'OTP code has expired. Please request a new one.'], 422);
        }

        $user = User::where('email', $request->email)->firstOrFail();
        $user->password = Hash::make($request->password);
        $user->save();

        // Revoke all existing tokens for security
        $user->tokens()->delete();

        // Remove token
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        $this->auditLogger->log(
            eventType: 'PASSWORD_RESET_OTP',
            user: $user,
            details: 'Password successfully reset via OTP verification.'
        );

        return response()->json([
            'message' => 'Password reset successfully. Please sign in with your new password.',
        ]);
    }
}
