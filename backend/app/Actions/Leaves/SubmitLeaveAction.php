<?php

namespace App\Actions\Leaves;

use App\Models\Leave;
use App\Models\LeaveBalance;
use App\Models\User;
use App\Services\AuditLoggerService;
use App\Services\LeaveAccrualService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class SubmitLeaveAction
{
    public function __construct(
        private AuditLoggerService $auditLogger,
        private LeaveAccrualService $leaveService,
        private NotificationService $notificationService
    ) {}

    public function execute(User $user, array $data, ?string $attachmentPath = null): Leave
    {
        $fractionType = $data['fraction_type'] ?? 'full_day';
        $leaveType = $data['leave_type'];
        $startDateStr = $data['start_date'];
        $endDateStr = $data['end_date'];

        // Evaluate Special Leaves per Syrian Labor Law
        if ($leaveType !== 'annual') {
            $specialEval = $this->leaveService->evaluateSpecialLeave($user, $leaveType, [
                'certified_medical' => $leaveType === 'sick' ? true : (bool)($data['certified_medical'] ?? false),
                'child_birth_order' => $data['child_birth_order'] ?? 1,
                'kinship_degree' => $data['kinship_degree'] ?? 1,
            ]);

            if (!$specialEval['allowed']) {
                throw ValidationException::withMessages([
                    'leave_type' => $specialEval['message'] ?? 'Special leave criteria not met.'
                ]);
            }
        }

        // Calculate deductible days excluding Fridays and Syrian Public Holidays
        $daysCount = $this->leaveService->calculateDeductibleDays($startDateStr, $endDateStr, $fractionType);

        $year = Carbon::parse($startDateStr)->year;

        // Auto-provision leave balance if not exists (using Syrian Labor Law entitlement)
        $balance = LeaveBalance::firstOrCreate(
            [
                'user_id' => $user->id,
                'leave_type' => $leaveType,
                'year' => $year,
            ],
            [
                'allocated_days' => match ($leaveType) {
                    'annual' => $this->leaveService->calculateAnnualLeaveEntitlement($user)['total_allocated'],
                    'sick_uncertified' => 4.00,
                    default => 30.00,
                },
                'used_days' => 0.00,
                'pending_days' => 0.00,
            ]
        );

        $remaining = $balance->allocated_days - $balance->used_days - $balance->pending_days;

        if ($daysCount > $remaining && $leaveType !== 'unpaid') {
            throw ValidationException::withMessages([
                'start_date' => "Insufficient {$leaveType} balance. Remaining available: {$remaining} days, requested: {$daysCount} days."
            ]);
        }

        // Determine approval tier:
        // Standard Annual leave and uncertified sick leave -> Direct supervisor
        // Other types (maternity, certified sick, marriage, bereavement, hajj, unpaid) -> HR department
        $isSupervisorTier = ($leaveType === 'annual' || $leaveType === 'sick_uncertified' || ($leaveType === 'sick' && empty($data['certified_medical'])));
        $approvalTier = $isSupervisorTier ? 'supervisor' : 'hr';

        $leave = Leave::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'leave_type' => $leaveType,
            'start_date' => $startDateStr,
            'end_date' => $endDateStr,
            'days_count' => $daysCount,
            'fraction_type' => $fractionType,
            'certified_medical' => $leaveType === 'sick' ? true : (bool)($data['certified_medical'] ?? false),
            'child_birth_order' => $data['child_birth_order'] ?? null,
            'kinship_degree' => $data['kinship_degree'] ?? null,
            'reason' => $data['reason'] ?? null,
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
            'supervisor_id' => $user->direct_manager_id,
            'approval_tier' => $approvalTier,
        ]);

        $balance->increment('pending_days', $daysCount);

        $this->auditLogger->log(
            eventType: 'LEAVE_SUBMITTED',
            user: $user,
            auditableType: Leave::class,
            auditableId: $leave->id,
            details: "Submitted {$fractionType} {$leaveType} request for {$daysCount} days. Routed to {$approvalTier}."
        );

        // DISPATCH NOTIFICATION APPROVAL CARD TO DIRECT MANAGER OR HR
        if ($approvalTier === 'supervisor' && $user->directManager) {
            // Direct Manager gets actionable card FIRST
            $this->notificationService->sendApprovalRequest(
                recipient: $user->directManager,
                applicant: $user,
                type: 'leave_request',
                title: "طلب إجازة جديد: {$user->name}",
                message: "قدم الموظف {$user->name} طلب {$leaveType} لمدة {$daysCount} يوم من {$startDateStr} إلى {$endDateStr}. يتطلب موافقتك كمسؤول مباشر.",
                targetType: 'Leave',
                targetId: $leave->id,
                metadata: [
                    'leave_type' => $leaveType,
                    'fraction_type' => $fractionType,
                    'days_count' => $daysCount,
                    'start_date' => $startDateStr,
                    'end_date' => $endDateStr,
                    'reason' => $data['reason'] ?? '',
                    'tier' => 'supervisor',
                ],
                actionUrl: '/leaves'
            );
        } else {
            // HR Officers get the actionable card
            $hrUsers = \App\Models\User::whereHas('role', function ($q) {
                $q->where('name', 'HR Admin');
            })->orWhereJsonContains('individual_permissions_json', 'leaves.approve')->get();

            foreach ($hrUsers as $hrOfficer) {
                $this->notificationService->sendApprovalRequest(
                    recipient: $hrOfficer,
                    applicant: $user,
                    type: 'leave_request',
                    title: "طلب إجازة استثنائية/إدارية: {$user->name}",
                    message: "قدم الموظف {$user->name} طلب {$leaveType} لمدة {$daysCount} يوم. يتطلب اعتماد الموارد البشرية.",
                    targetType: 'Leave',
                    targetId: $leave->id,
                    metadata: [
                        'leave_type' => $leaveType,
                        'fraction_type' => $fractionType,
                        'days_count' => $daysCount,
                        'start_date' => $startDateStr,
                        'end_date' => $endDateStr,
                        'reason' => $data['reason'] ?? '',
                        'tier' => 'hr',
                    ],
                    actionUrl: '/leaves'
                );
            }
        }

        return $leave;
    }
}
