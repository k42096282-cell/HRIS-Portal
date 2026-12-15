<?php

namespace App\Services;

use App\Models\LeaveBalance;
use App\Models\Overtime;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OvertimeService
{
    public function __construct(private LeaveAccrualService $leaveAccrualService) {}

    /**
     * Submit an overtime request.
     * - Minimum 2.00 hours.
     * - If submitted by employee himself: status -> 'pending_manager'
     * - If submitted by line manager on behalf of subordinate: status -> 'pending_higher_manager'
     */
    public function submitOvertime(User $submitter, array $data): Overtime
    {
        $targetUserId = !empty($data['user_id']) ? (int)$data['user_id'] : $submitter->id;
        $targetUser = ($targetUserId === $submitter->id) ? $submitter : User::findOrFail($targetUserId);

        $hours = (float)$data['hours'];
        if ($hours < 2.00) {
            throw new \InvalidArgumentException('الحد الأدنى لطلب ساعات العمل الإضافي هو ساعتان (2.0).');
        }

        // Determine workflow step
        if ($submitter->id === $targetUser->id) {
            // Employee submitted -> needs line manager approval
            $status = 'pending_manager';
            $managerId = $targetUser->direct_manager_id;
            $higherManagerId = null;
        } else {
            // Manager submitted for employee
            // "وفي حال قدمها المسؤول المباشر فهي تذهب لموافقة مديره او مسؤوله المباشر"
            $status = 'pending_higher_manager';
            $managerId = $submitter->id;
            $higherManagerId = $submitter->direct_manager_id;
        }

        return Overtime::create([
            'user_id' => $targetUser->id,
            'company_id' => $targetUser->company_id,
            'submitted_by' => $submitter->id,
            'overtime_date' => $data['overtime_date'],
            'hours' => $hours,
            'reason' => $data['reason'],
            'status' => $status,
            'manager_id' => $managerId,
            'manager_approved_at' => ($submitter->id !== $targetUser->id) ? Carbon::now() : null,
            'higher_manager_id' => $higherManagerId,
        ]);
    }

    /**
     * Process Line Manager approval.
     */
    public function approveByManager(Overtime $overtime, User $approver): Overtime
    {
        if ($overtime->status !== 'pending_manager') {
            throw new \DomainException('طلب العمل الإضافي ليس في مرحلة موافقة المسؤول المباشر.');
        }

        $overtime->update([
            'status' => 'pending_hr',
            'manager_id' => $approver->id,
            'manager_approved_at' => Carbon::now(),
        ]);

        return $overtime;
    }

    /**
     * Process Higher Manager approval (when submitted by direct manager).
     */
    public function approveByHigherManager(Overtime $overtime, User $approver): Overtime
    {
        if ($overtime->status !== 'pending_higher_manager') {
            throw new \DomainException('طلب العمل الإضافي ليس في مرحلة موافقة المسؤول الأعلى.');
        }

        $overtime->update([
            'status' => 'pending_hr',
            'higher_manager_id' => $approver->id,
            'higher_manager_approved_at' => Carbon::now(),
        ]);

        return $overtime;
    }

    /**
     * Process HR Approval and Settlement.
     * Options:
     * 1) 'cash': Pay cash based on hourly rate * multiplier (Holiday/Friday 300% or regular overtime rate 150%).
     * 2) 'leave_hours': Convert hours to annual leave balance (hours / 8.0 = days added to annual leave balance).
     */
    public function settleByHr(Overtime $overtime, User $hrUser, string $compensationType): Overtime
    {
        if ($overtime->status !== 'pending_hr') {
            throw new \DomainException('طلب العمل الإضافي ليس في مرحلة اعتماد الموارد البشرية.');
        }

        if (!in_array($compensationType, ['cash', 'leave_hours'], true)) {
            throw new \InvalidArgumentException('نوع التعويض غير صالح. يجب اختيار صرف نقد أو إضافة إلى الإجازة السنوية.');
        }

        return DB::transaction(function () use ($overtime, $hrUser, $compensationType) {
            $user = $overtime->user;
            $overtimeDate = Carbon::parse($overtime->overtime_date);
            $hours = (float)$overtime->hours;

            // Check holiday or Friday multiplier
            $holidayRate = $this->leaveAccrualService->calculateHolidayOvertimeRate($overtimeDate);
            $multiplier = $holidayRate['is_holiday_work'] ? 3.00 : 1.50; // 300% for holiday/rest day, 150% standard overtime

            $monthlySalary = (float)($user->basic_salary ?? 0);
            $hourlyWage = $monthlySalary > 0 ? ($monthlySalary / 240) : 0; // 30 days * 8 hours

            $cashAmount = null;
            $leaveDaysAdded = null;

            if ($compensationType === 'cash') {
                $cashAmount = round($hours * $hourlyWage * $multiplier, 2);
            } else {
                // leave_hours added to annual leave days
                // Effective hours = hours * (multiplier for time off if applicable, standard 1:1 or 8h = 1 day)
                $leaveDaysAdded = round($hours / 8.0, 2);

                $currentYear = $overtimeDate->year;
                $balance = LeaveBalance::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'year' => $currentYear,
                        'leave_type' => 'annual',
                    ],
                    [
                        'allocated_days' => 14,
                        'used_days' => 0,
                        'pending_days' => 0,
                    ]
                );

                $balance->increment('allocated_days', $leaveDaysAdded);
            }

            $overtime->update([
                'status' => 'approved',
                'hr_id' => $hrUser->id,
                'hr_approved_at' => Carbon::now(),
                'compensation_type' => $compensationType,
                'cash_amount' => $cashAmount,
                'leave_days_added' => $leaveDaysAdded,
            ]);

            return $overtime;
        });
    }

    /**
     * Reject an overtime request at any stage.
     */
    public function reject(Overtime $overtime, User $rejecter, string $reason): Overtime
    {
        $overtime->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
        ]);

        return $overtime;
    }
}
