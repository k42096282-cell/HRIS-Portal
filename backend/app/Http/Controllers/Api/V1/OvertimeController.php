<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Overtime\ApproveOvertimeRequest;
use App\Http\Requests\Overtime\StoreOvertimeRequest;
use App\Http\Resources\OvertimeResource;
use App\Models\Overtime;
use App\Models\User;
use App\Services\AuditLoggerService;
use App\Services\OvertimeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OvertimeController extends Controller
{
    public function __construct(
        private OvertimeService $overtimeService,
        private AuditLoggerService $auditLogger
    ) {}

    /**
     * List overtimes relevant to the user:
     * - Subordinates' overtimes (if manager)
     * - All overtimes (if HR Admin / Super Admin)
     * - User's own overtimes
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isHr = $user->isSuperAdmin() || $user->isHrAdmin();

        $query = Overtime::with(['user.position', 'submitter', 'manager', 'higherManager', 'hr'])
            ->latest('overtime_date');

        if (!$isHr) {
            // Can see own records, or records where user is manager/higher_manager, or records of direct subordinates
            $subordinateIds = User::where('direct_manager_id', $user->id)->pluck('id')->toArray();

            $query->where(function ($q) use ($user, $subordinateIds) {
                $q->where('user_id', $user->id)
                  ->orWhere('submitted_by', $user->id)
                  ->orWhere('manager_id', $user->id)
                  ->orWhere('higher_manager_id', $user->id)
                  ->orWhereIn('user_id', $subordinateIds);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('user_id') && $isHr) {
            $query->where('user_id', $request->input('user_id'));
        }

        $overtimes = $query->paginate(25);

        return response()->json([
            'data' => OvertimeResource::collection($overtimes),
            'meta' => [
                'current_page' => $overtimes->currentPage(),
                'last_page' => $overtimes->lastPage(),
                'total' => $overtimes->total(),
            ]
        ]);
    }

    /**
     * Submit an Overtime Request.
     */
    public function store(StoreOvertimeRequest $request): JsonResponse
    {
        $user = $request->user();
        $targetUserId = $request->input('user_id') ? (int)$request->input('user_id') : $user->id;

        // Validation of manager submission rights:
        // If submitting for someone else, the submitter must be their direct manager or HR Admin
        if ($targetUserId !== $user->id && !$user->isSuperAdmin() && !$user->isHrAdmin()) {
            $targetUser = User::findOrFail($targetUserId);
            if ($targetUser->direct_manager_id !== $user->id) {
                return response()->json([
                    'message' => 'غير مصرح: يمكنك فقط تقديم ساعات إضافية لمرؤوسيك المباشرين.'
                ], 403);
            }
        }

        try {
            $overtime = $this->overtimeService->submitOvertime($user, $request->validated());

            $this->auditLogger->log(
                eventType: 'OVERTIME_REQUESTED',
                user: $user,
                details: "Overtime of {$overtime->hours} hours submitted for user ID {$targetUserId} on {$overtime->overtime_date}."
            );

            return response()->json([
                'message' => 'تم تقديم طلب ساعات العمل الإضافي بنجاح.',
                'overtime' => new OvertimeResource($overtime->load(['user', 'submitter'])),
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Approve or Reject Overtime Request.
     */
    public function approve(ApproveOvertimeRequest $request, Overtime $overtime): JsonResponse
    {
        $user = $request->user();
        $action = $request->input('action');
        $isHr = $user->isSuperAdmin() || $user->isHrAdmin();

        if ($action === 'reject') {
            $this->overtimeService->reject($overtime, $user, $request->input('rejection_reason', 'تم الرفض بدون إبداء سبب.'));

            $this->auditLogger->log(
                eventType: 'OVERTIME_REJECTED',
                user: $user,
                details: "Overtime ID {$overtime->id} rejected."
            );

            return response()->json(['message' => 'تم رفض طلب الساعات الإضافية بنجاح.', 'overtime' => new OvertimeResource($overtime)]);
        }

        // Action is approve:
        try {
            if ($overtime->status === 'pending_manager') {
                // Must be direct manager or HR
                $isDirectManager = ($overtime->manager_id === $user->id) || ($overtime->user?->direct_manager_id === $user->id);
                if (!$isDirectManager && !$isHr) {
                    return response()->json(['message' => 'غير مصرح لك باعتماد هذا الطلب كمسؤول مباشر.'], 403);
                }

                $this->overtimeService->approveByManager($overtime, $user);

                $this->auditLogger->log(
                    eventType: 'OVERTIME_MANAGER_APPROVED',
                    user: $user,
                    details: "Overtime ID {$overtime->id} approved by manager."
                );

                return response()->json(['message' => 'تمت موافقة المسؤول المباشر وتحويل الطلب للموارد البشرية.', 'overtime' => new OvertimeResource($overtime)]);
            }

            if ($overtime->status === 'pending_higher_manager') {
                // Must be higher manager or HR
                $isHigherManager = ($overtime->higher_manager_id === $user->id) || ($overtime->submitter?->direct_manager_id === $user->id);
                if (!$isHigherManager && !$isHr) {
                    return response()->json(['message' => 'غير مصرح لك باعتماد هذا الطلب كمسؤول أعلى للمدير المباشر.'], 403);
                }

                $this->overtimeService->approveByHigherManager($overtime, $user);

                $this->auditLogger->log(
                    eventType: 'OVERTIME_HIGHER_MANAGER_APPROVED',
                    user: $user,
                    details: "Overtime ID {$overtime->id} approved by higher manager."
                );

                return response()->json(['message' => 'تمت موافقة المسؤول الأعلى وتحويل الطلب للموارد البشرية.', 'overtime' => new OvertimeResource($overtime)]);
            }

            if ($overtime->status === 'pending_hr') {
                if (!$isHr) {
                    return response()->json(['message' => 'غير مصرح: مرحلة الاعتماد النهائي والتسوية محصورة بقسم الموارد البشرية.'], 403);
                }

                $compensationType = $request->input('compensation_type');
                if (!$compensationType) {
                    return response()->json(['message' => 'يرجى تحديد خيار التعويض: صرف نقد أو إضافة إلى الإجازة السنوية.'], 422);
                }

                $this->overtimeService->settleByHr($overtime, $user, $compensationType);

                $this->auditLogger->log(
                    eventType: 'OVERTIME_HR_SETTLED',
                    user: $user,
                    details: "Overtime ID {$overtime->id} settled with {$compensationType} by HR."
                );

                $msg = $compensationType === 'cash' 
                    ? "تم اعتماد الطلب بنجاح وصرف مبلغ نقدي قدره {$overtime->cash_amount}." 
                    : "تم اعتماد الطلب بنجاح وإضافة {$overtime->leave_days_added} يوم إلى رصيد الإجازات السنوية.";

                return response()->json(['message' => $msg, 'overtime' => new OvertimeResource($overtime)]);
            }

            return response()->json(['message' => 'الطلب مكتمل مسبقاً أو غير قابل للتعديل.'], 400);

        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Get direct subordinates for a manager to allow selecting them in overtime form.
     */
    public function subordinates(Request $request): JsonResponse
    {
        $user = $request->user();
        $isHr = $user->isSuperAdmin() || $user->isHrAdmin();

        if ($isHr) {
            $users = User::select('id', 'name', 'employee_id', 'position_id', 'department')
                ->where('status', 'active')
                ->get();
        } else {
            $users = User::select('id', 'name', 'employee_id', 'position_id', 'department')
                ->where('direct_manager_id', $user->id)
                ->where('status', 'active')
                ->get();
        }

        return response()->json(['data' => $users]);
    }
}
