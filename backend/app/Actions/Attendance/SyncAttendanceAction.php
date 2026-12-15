<?php

namespace App\Actions\Attendance;

use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceDeductionService;
use App\Services\AuditLoggerService;
use Carbon\Carbon;

class SyncAttendanceAction
{
    public function __construct(
        private AttendanceDeductionService $deductionService,
        private AuditLoggerService $auditLogger
    ) {}

    public function execute(array $records, User $admin): void
    {
        foreach ($records as $record) {
            $user = User::where('employee_id', $record['employee_id'])->first();
            if (!$user) {
                continue;
            }

            $dateStr = $record['date'];
            $clockInStr = $record['clock_in'] ?? null;
            $clockOutStr = $record['clock_out'] ?? null;

            $workHours = 0.0;
            $overtimeHours = 0.0;

            if ($clockInStr && $clockOutStr) {
                $clockIn = Carbon::parse("{$dateStr} {$clockInStr}");
                $clockOut = Carbon::parse("{$dateStr} {$clockOutStr}");
                $workHours = round($clockIn->diffInMinutes($clockOut) / 60.0, 2);
                $overtimeHours = $workHours > 8.0 ? round($workHours - 8.0, 2) : 0.0;
            }

            // Execute Policy Engine deduction calculation
            $deductionResult = $this->deductionService->processPunch(
                $user,
                $dateStr,
                $clockInStr,
                $clockOutStr,
                (bool)($record['is_bus_delayed'] ?? false)
            );

            $status = 'present';
            if ($deductionResult['net_delay_minutes'] > 0) {
                $status = 'late';
            }

            Attendance::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'date' => $dateStr,
                ],
                [
                    'clock_in' => $clockInStr,
                    'clock_out' => $clockOutStr,
                    'work_hours' => $workHours,
                    'overtime_hours' => $overtimeHours,
                    'status' => $status,
                    'delay_minutes' => $deductionResult['gross_late_minutes'] ?? 0,
                    'grace_minutes_used' => $deductionResult['grace_used'] ?? 0,
                    'delay_deduction_hours' => $deductionResult['deduction_hours'] ?? 0.00,
                    'delay_deduction_amount' => $deductionResult['deduction_amount'] ?? 0.00,
                    'is_bus_delayed' => (bool)($record['is_bus_delayed'] ?? false),
                    'is_forgotten_punch' => (bool)($record['is_forgotten_punch'] ?? false),
                ]
            );

            if ($deductionResult['warning_triggered']) {
                $this->auditLogger->log(
                    eventType: 'ATTENDANCE_VERBAL_WARNING',
                    user: $user,
                    details: "Unexcused delay of {$deductionResult['net_delay_minutes']} mins on {$dateStr} triggered verbal warning + 1 day wage deduction."
                );
            }
        }

        $this->auditLogger->log(
            eventType: 'ATTENDANCE_SYNCED',
            user: $admin,
            details: "Synced bulk biometric attendance records with penalty tier calculations."
        );
    }
}
