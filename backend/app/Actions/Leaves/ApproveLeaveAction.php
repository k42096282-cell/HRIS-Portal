<?php

namespace App\Actions\Leaves;

use App\Models\Leave;
use App\Models\LeaveBalance;
use App\Models\User;
use App\Services\AuditLoggerService;
use Carbon\Carbon;

class ApproveLeaveAction
{
    public function __construct(private AuditLoggerService $auditLogger)
    {
    }

    public function execute(Leave $leave, User $approver, string $status, ?string $rejectionReason = null): Leave
    {
        $leave->status = $status;
        $leave->approved_by = $approver->id;
        $leave->approved_at = now();
        $leave->rejection_reason = $rejectionReason;
        $leave->save();

        if ($status === 'approved') {
            // Check if approver is HR or Direct Manager
            $isHr = $approver->isHrAdmin() || $approver->hasPermission('leaves.approve');
            $isDirectManager = $leave->user?->direct_manager_id === $approver->id || $leave->supervisor_id === $approver->id;

            if ($isDirectManager && !$isHr && $leave->approval_tier === 'supervisor') {
                // Direct Manager first step approval -> advance to HR
                $leave->direct_manager_approved_at = now();
                $leave->direct_manager_approved_by = $approver->id;
                $leave->status = 'manager_approved';
                $leave->approval_tier = 'hr';
                $leave->save();

                $this->auditLogger->log($approver, 'LEAVE_MANAGER_APPROVED', "Direct manager approved leave request #{$leave->id}, awaiting HR final approval.");
                return $leave;
            }

            // Final Approval by HR
            $leave->hr_approved_at = now();
            $leave->hr_approved_by = $approver->id;
            $leave->status = 'approved';
            $leave->reflected_in_attendance = true;
            $leave->save();

            // Automatically reflect in attendance records as approved leave
            $startDate = Carbon::parse($leave->start_date);
            $endDate = Carbon::parse($leave->end_date);
            for ($d = $startDate->copy(); $d->lte($endDate); $d->addDay()) {
                if ($d->isFriday()) continue; // Skip weekend
                \App\Models\AttendanceRecord::updateOrCreate(
                    [
                        'user_id' => $leave->user_id,
                        'date' => $d->toDateString(),
                    ],
                    [
                        'status' => 'on_leave',
                        'notes' => "إجازة معتمدة رسمياً: {$leave->leave_type} (طلب #{$leave->id})",
                        'actual_hours' => 0,
                        'delay_minutes' => 0,
                    ]
                );
            }
        }

        $balance = LeaveBalance::where('user_id', $leave->user_id)
            ->where('leave_type', $leave->leave_type)
            ->where('year', Carbon::parse($leave->start_date)->year)
            ->first();

        if ($balance) {
            if ($status === 'approved') {
                $balance->pending_days = max(0, $balance->pending_days - $leave->days_count);
                $balance->used_days += $leave->days_count;
                $balance->save();
            } elseif ($status === 'rejected') {
                $balance->pending_days = max(0, $balance->pending_days - $leave->days_count);
                $balance->save();
            }
        }

        $logEvent = $status === 'approved' ? 'LEAVE_APPROVED' : 'LEAVE_REJECTED';
        $this->auditLogger->log($approver, $logEvent, ucfirst($status) . " leave request #{$leave->id}");

        return $leave;
    }
}
