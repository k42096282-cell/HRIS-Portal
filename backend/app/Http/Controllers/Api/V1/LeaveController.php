<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Leaves\ApproveLeaveAction;
use App\Actions\Leaves\SubmitLeaveAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leaves\ApproveLeaveRequest;
use App\Http\Requests\Leaves\SubmitLeaveRequest;
use App\Http\Resources\LeaveBalanceResource;
use App\Http\Resources\LeaveResource;
use App\Models\Leave;
use App\Models\LeaveBalance;
use App\Services\LeaveAccrualService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(private LeaveAccrualService $accrualService) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Leave::with([
            'user:id,name,employee_id,department,direct_manager_id,company_id',
            'supervisor:id,name,employee_id',
            'approver:id,name,employee_id'
        ]);

        // Check for status filter
        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'pending') {
                $query->whereIn('status', ['pending', 'manager_approved']);
            } else {
                $query->where('status', $status);
            }
        }

        // If user is supervisor, can view requests where supervisor_id == user->id
        // If HR/SuperAdmin, can view all
        if (!$user->isHrAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere('supervisor_id', $user->id);
            });
        }

        return LeaveResource::collection($query->latest()->paginate());
    }

    public function balances(Request $request)
    {
        $user = $request->user();
        $year = now()->year;

        // Auto-provision annual leave balance if not exists based on Syrian Labor Law Art. 167 tier
        LeaveBalance::firstOrCreate(
            [
                'user_id' => $user->id,
                'leave_type' => 'annual',
                'year' => $year,
            ],
            [
                'allocated_days' => $this->accrualService->calculateAnnualLeaveEntitlement($user)['total_allocated'],
                'used_days' => 0.00,
                'pending_days' => 0.00,
            ]
        );

        // Auto-provision uncertified sick leave balance (4 days without medical report)
        LeaveBalance::firstOrCreate(
            [
                'user_id' => $user->id,
                'leave_type' => 'sick_uncertified',
                'year' => $year,
            ],
            [
                'allocated_days' => 4.00,
                'used_days' => 0.00,
                'pending_days' => 0.00,
            ]
        );

        $balances = LeaveBalance::where('user_id', $user->id)
            ->where('year', $year)
            ->get();

        return LeaveBalanceResource::collection($balances);
    }

    /**
     * Return Syrian Labor Law entitlement metadata & tier rules.
     */
    public function entitlement(Request $request): JsonResponse
    {
        $entitlement = $this->accrualService->calculateAnnualLeaveEntitlement($request->user());

        return response()->json([
            'entitlement' => $entitlement,
            'policy' => 'Syrian Labor Law No. 17 (2010) Art. 167 & The Bridge Co. Attendance & Leave Policy (15 Sep 2026)',
            'fraction_types_allowed' => [
                ['key' => 'full_day', 'deduction' => 1.0, 'name' => 'Full Day (1.0)'],
                ['key' => 'half_day_start', 'deduction' => 0.5, 'name' => 'Half Day - Start of Shift (0.5)'],
                ['key' => 'half_day_end', 'deduction' => 0.5, 'name' => 'Half Day - End of Shift (0.5)'],
                ['key' => 'quarter_day', 'deduction' => 0.25, 'name' => 'Quarter Day - Mid Shift (0.25)'],
            ],
        ]);
    }

    public function store(SubmitLeaveRequest $request, SubmitLeaveAction $action)
    {
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leaves/attachments', 'public');
        }

        $creator = $request->user();
        $targetUser = $creator;

        // If manager or HR submitting on behalf of another employee
        if ($request->filled('user_id') && $request->input('user_id') != $creator->id) {
            $candidateUser = \App\Models\User::findOrFail($request->input('user_id'));
            $isDirectManager = ($candidateUser->direct_manager_id === $creator->id);
            $isHr = $creator->isHrAdmin() || $creator->hasPermission('leaves.manage');

            if (!$isDirectManager && !$isHr && !$creator->isSuperAdmin()) {
                abort(403, 'غير مصرح لك بتقديم إجازة نيابة عن هذا الموظف.');
            }
            $targetUser = $candidateUser;
        }

        $leave = $action->execute($targetUser, $request->validated(), $attachmentPath);

        return new LeaveResource($leave->load(['user', 'supervisor']));
    }

    public function approve(ApproveLeaveRequest $request, Leave $leave, ApproveLeaveAction $action)
    {
        $user = $request->user();

        // Check if supervisor or HR
        $isSupervisor = ($leave->supervisor_id === $user->id);
        $isHrOrAdmin = $user->isHrAdmin();

        if (!$isSupervisor && !$isHrOrAdmin) {
            abort(403, 'Unauthorized to approve this leave request.');
        }

        // Supervisor / Direct Manager approves annual/uncertified sick -> advances to manager_approved, then HR
        if ($leave->approval_tier === 'supervisor' && $isSupervisor && !$isHrOrAdmin) {
            if ($request->status === 'approved') {
                $leave->update([
                    'status' => 'manager_approved',
                    'approval_tier' => 'hr',
                    'supervisor_approved_at' => now(),
                    'direct_manager_approved_at' => now(),
                    'direct_manager_approved_by' => $user->id,
                ]);

                return new LeaveResource($leave->load(['user', 'supervisor']));
            } else {
                $leave->update([
                    'status' => 'rejected',
                    'rejection_reason' => $request->rejection_reason,
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ]);

                $year = $leave->start_date->year;
                $balance = LeaveBalance::where('user_id', $leave->user_id)
                    ->where('leave_type', $leave->leave_type)
                    ->where('year', $year)
                    ->first();
                if ($balance) {
                    $balance->decrement('pending_days', $leave->days_count);
                }

                return new LeaveResource($leave->load(['user', 'supervisor']));
            }
        }

        // Final Approval by HR (or direct HR approval for HR-tier leaves)
        $leave = $action->execute(
            $leave,
            $user,
            $request->status,
            $request->rejection_reason
        );

        return new LeaveResource($leave->load(['user', 'supervisor']));
    }
}
