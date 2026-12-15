<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Leave;
use App\Models\FinancialAdvance;
use App\Models\EmployeeMemo;
use App\Actions\Leaves\ApproveLeaveAction;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    /**
     * Get user notifications with counts, filtered by category or priority
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Notification::with('sender:id,name,employee_id,email')
            ->where('user_id', $user->id);

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        if ($request->input('filter') === 'actions') {
            $query->where('requires_action', true)->where('action_status', 'pending');
        }

        $notifications = $query->latest()->paginate($request->input('per_page', 25));

        $unreadCount = Notification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $pendingActionCount = Notification::where('user_id', $user->id)
            ->where('requires_action', true)
            ->where('action_status', 'pending')
            ->count();

        // Categorized counts for UI chips
        $approvalsCount = Notification::where('user_id', $user->id)
            ->where('category', 'approval')
            ->where('action_status', 'pending')
            ->count();

        $complianceCount = Notification::where('user_id', $user->id)
            ->where('category', 'compliance')
            ->where('action_status', 'pending')
            ->count();

        return response()->json([
            'data' => $notifications->items(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
                'unread_count' => $unreadCount,
                'pending_action_count' => $pendingActionCount,
                'approvals_count' => $approvalsCount,
                'compliance_count' => $complianceCount,
            ]
        ]);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->update(['read_at' => now()]);

        return response()->json(['message' => 'تم تحديد الإشعار كمقروء.']);
    }

    /**
     * Mark all user notifications as read
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'تم تحديد جميع الإشعارات كمقروءة.']);
    }

    /**
     * Handle Action directly from Notification Card (Approve / Reject / Acknowledge)
     */
    public function respondToAction(
        Request $request,
        Notification $notification,
        ApproveLeaveAction $approveLeaveAction,
        NotificationService $notificationService
    ): JsonResponse {
        $user = $request->user();

        if ($notification->user_id !== $user->id) {
            abort(403, 'غير مصرح لك باتخاذ إجراء على هذا الإشعار.');
        }

        if (!$notification->requires_action || $notification->action_status !== 'pending') {
            return response()->json(['message' => 'تم اتخاذ الإجراء مسبقاً على هذا الطلب.'], 400);
        }

        $validated = $request->validate([
            'action' => 'required|in:approved,rejected,acknowledged',
            'notes' => 'nullable|string|max:500',
        ]);

        $status = $validated['action'];
        $notes = $validated['notes'] ?? null;

        // 1. LEAVE APPROVAL WORKFLOW
        if ($notification->target_type === 'Leave') {
            $leave = Leave::with('user')->find($notification->target_id);
            if (!$leave) {
                return response()->json(['message' => 'طلب الإجازة غير موجود.'], 404);
            }

            $isSupervisor = ($leave->supervisor_id === $user->id);
            $isHrOrAdmin = $user->isHrAdmin() || $user->hasPermission('leaves.approve');

            if (!$isSupervisor && !$isHrOrAdmin) {
                abort(403, 'غير مصرح لك بالموافقة على هذا الطلب.');
            }

            // Direct Manager Approval -> Elevates to HR
            if ($leave->approval_tier === 'supervisor' && $isSupervisor && !$isHrOrAdmin) {
                if ($status === 'approved') {
                    $leave->update([
                        'status' => 'manager_approved',
                        'approval_tier' => 'hr',
                        'supervisor_approved_at' => now(),
                        'direct_manager_approved_at' => now(),
                        'direct_manager_approved_by' => $user->id,
                    ]);

                    // Send actionable notification to HR department
                    $hrUsers = \App\Models\User::whereHas('role', function ($q) {
                        $q->where('name', 'HR Admin');
                    })->orWhereJsonContains('individual_permissions_json', 'leaves.approve')->get();

                    foreach ($hrUsers as $hrUser) {
                        $notificationService->sendApprovalRequest(
                            recipient: $hrUser,
                            applicant: $leave->user,
                            type: 'leave_request',
                            title: "طلب إجازة معتمد من المدير: {$leave->user->name}",
                            message: "وافق المدير المباشر ({$user->name}) على طلب إجازة {$leave->days_count} يوم. يرجى الاعتماد النهائي للموارد البشرية.",
                            targetType: 'Leave',
                            targetId: $leave->id,
                            metadata: [
                                'leave_type' => $leave->leave_type,
                                'days_count' => $leave->days_count,
                                'start_date' => $leave->start_date ? $leave->start_date->format('Y-m-d') : null,
                                'end_date' => $leave->end_date ? $leave->end_date->format('Y-m-d') : null,
                                'manager_name' => $user->name,
                                'tier' => 'hr',
                            ],
                            actionUrl: '/leaves',
                            priority: 'high'
                        );
                    }

                    // Inform applicant
                    $notificationService->sendNotice(
                        recipient: $leave->user,
                        title: 'موافقة المدير المباشر على الإجازة',
                        message: "تمت موافقة مديرك المباشر ({$user->name}) على طلب الإجازة وتحويله لاعتماد الموارد البشرية النهائي.",
                        type: 'leave_update',
                        senderId: $user->id,
                        actionUrl: '/leaves'
                    );
                } else {
                    $leave->update([
                        'status' => 'rejected',
                        'rejection_reason' => $notes,
                        'approved_by' => $user->id,
                        'approved_at' => now(),
                    ]);

                    $notificationService->sendNotice(
                        recipient: $leave->user,
                        title: 'رفض طلب الإجازة من المدير المباشر',
                        message: "تم رفض طلب إجازتك من قبل المدير المباشر ({$user->name}). السبب: " . ($notes ?? 'لم يذكر سبب'),
                        type: 'leave_update',
                        senderId: $user->id,
                        actionUrl: '/leaves',
                        priority: 'high'
                    );
                }
            } else {
                // Final HR Approval
                $approveLeaveAction->execute($leave, $user, $status, $notes);

                $notificationService->sendNotice(
                    recipient: $leave->user,
                    title: $status === 'approved' ? 'اعتماد الإجازة رسمياً (HR)' : 'رفض الإجازة (HR)',
                    message: $status === 'approved' 
                        ? 'تم اعتماد طلب الإجازة رسمياً من إدارة الموارد البشرية وانعكاسها على جدول دوامك.' 
                        : "تم رفض طلب الإجازة من قبل إدارة الموارد البشرية. السبب: " . ($notes ?? 'لا يوجد'),
                    type: 'leave_update',
                    senderId: $user->id,
                    actionUrl: '/leaves',
                    priority: $status === 'approved' ? 'normal' : 'high'
                );
            }
        } 
        // 2. FINANCIAL ADVANCES & LOANS WORKFLOW
        elseif ($notification->target_type === 'FinancialAdvance') {
            $advance = FinancialAdvance::with('user')->find($notification->target_id);
            if (!$advance) {
                return response()->json(['message' => 'الطلب المالي غير موجود.'], 404);
            }

            if ($status === 'approved') {
                $advance->update([
                    'status' => 'approved',
                    'hr_approved_at' => now(),
                    'approved_by' => $user->id,
                ]);

                $notificationService->sendNotice(
                    recipient: $advance->user,
                    title: 'موافقة على الطلب المالي (HR)',
                    message: "تمت موافقة الموارد البشرية على طلبك ({$advance->request_type}) وتم تحويله للمدير المالي للصرف.",
                    type: 'advance_update',
                    senderId: $user->id,
                    actionUrl: '/advances'
                );
            } else {
                $advance->update([
                    'status' => 'rejected',
                    'rejection_reason' => $notes,
                    'approved_by' => $user->id,
                ]);

                $notificationService->sendNotice(
                    recipient: $advance->user,
                    title: 'رفض الطلب المالي',
                    message: "تم رفض طلبك المالي من قبل ({$user->name}). السبب: " . ($notes ?? 'لا يوجد'),
                    type: 'advance_update',
                    senderId: $user->id,
                    actionUrl: '/advances',
                    priority: 'high'
                );
            }
        }
        // 3. EMPLOYEE MEMO / DISCIPLINARY ACKNOWLEDGMENT
        elseif ($notification->target_type === 'EmployeeMemo') {
            $memo = EmployeeMemo::find($notification->target_id);
            if ($memo) {
                $memo->update([
                    'status' => 'acknowledged',
                    'acknowledged_at' => now(),
                    'employee_comments' => $notes,
                ]);

                $notificationService->sendNotice(
                    recipient: $memo->issuer,
                    title: "إقرار استلام مذكرة: {$user->name}",
                    message: "قام الموظف {$user->name} بالتوقيع وإقرار استلام المذكرة الإدارية رقم #{$memo->id}.",
                    type: 'memo_update',
                    senderId: $user->id,
                    actionUrl: '/employee-relations'
                );
            }
            $status = 'acknowledged';
        }

        // Update notification card status
        $notification->update([
            'action_status' => $status,
            'actioned_at' => now(),
            'read_at' => now(),
        ]);

        return response()->json([
            'message' => "تم تنفيذ الإجراء بنجاح: " . match($status) {
                'approved' => 'موافقة واعتماد',
                'rejected' => 'رفض الطلب',
                'acknowledged' => 'إقرار واستلام وتوقيع رقمي',
                default => 'مكتمل'
            },
            'notification' => $notification->fresh(['sender:id,name,employee_id']),
        ]);
    }
}
