<?php

namespace App\Actions\Payroll;

use App\Models\Attendance;
use App\Models\FinancialAdvance;
use App\Models\Leave;
use App\Models\Payroll;
use App\Models\User;
use App\Services\AuditLoggerService;
use Carbon\Carbon;

class RunPayrollAction
{
    public function __construct(private AuditLoggerService $auditLogger)
    {
    }

    public function execute(string $payrollMonth, int $companyId, User $admin): int
    {
        $users = User::where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->get();

        $count = 0;

        foreach ($users as $user) {
            $basicSalary = (float)($user->basic_salary ?? 0);
            $dailyWage = $basicSalary / 30.0;
            $hourlyWage = $dailyWage / 8.0;

            // 1. Advance Installment Deductions
            $activeAdvances = FinancialAdvance::where('user_id', $user->id)
                ->where('status', 'approved')
                ->where('start_deduction_month', '<=', $payrollMonth)
                ->get();

            $advanceDeduction = 0;
            foreach ($activeAdvances as $advance) {
                $monthsDiff = Carbon::parse($advance->start_deduction_month . '-01')
                    ->diffInMonths(Carbon::parse($payrollMonth . '-01'));

                if ($monthsDiff < $advance->installments_count && $monthsDiff >= 0) {
                    $advanceDeduction += (float)$advance->monthly_installment;
                }
            }

            // 2. Attendance Late Deductions (The Bridge Co. Attendance Policy Engine)
            $attendanceRecords = Attendance::where('user_id', $user->id)
                ->where('date', 'like', "{$payrollMonth}-%")
                ->get();

            $delayDeductions = (float) $attendanceRecords->sum('delay_deduction_amount');

            // 3. Holiday Overtime 300% Multiplier Engine (Normal wage + 200% premium)
            // Regular overtime: hours * hourlyWage * 1.5
            // Holiday overtime: hours * hourlyWage * 3.0 (300% rate)
            $regularOvertimeHours = (float) $attendanceRecords->where('is_holiday_work', false)->sum('overtime_hours');
            $holidayOvertimeHours = (float) $attendanceRecords->where('is_holiday_work', true)->sum('overtime_hours');

            $regularOvertimePay = round($regularOvertimeHours * $hourlyWage * 1.5, 2);
            $holidayOvertimePay = round($holidayOvertimeHours * $hourlyWage * 3.0, 2);
            $totalOvertime = round($regularOvertimePay + $holidayOvertimePay, 2);

            // 4. Certified Sick Leave Discount per Syrian Labor Law
            // First 90 days in contract year @ 70% basic wage (30% discount deducted)
            $sickLeavesInMonth = Leave::where('user_id', $user->id)
                ->where('leave_type', 'sick')
                ->where('certified_medical', true)
                ->where('start_date', 'like', "{$payrollMonth}-%")
                ->where('status', 'approved')
                ->get();

            $sickDiscount = 0.0;
            foreach ($sickLeavesInMonth as $sl) {
                // Deduct 30% of daily wage for each sick day (since pay is 70%)
                $sickDiscount += round((float)$sl->days_count * $dailyWage * 0.30, 2);
            }

            $allowances = 0.0;
            $generalDeductions = round($delayDeductions + $sickDiscount, 2);

            $netSalary = round($basicSalary + $allowances + $totalOvertime - $generalDeductions - $advanceDeduction, 2);

            $payroll = Payroll::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'company_id' => $companyId,
                    'payroll_month' => $payrollMonth,
                ],
                [
                    'basic_salary' => $basicSalary,
                    'allowances' => $allowances,
                    'overtime' => $totalOvertime,
                    'holiday_overtime_pay' => $holidayOvertimePay,
                    'delay_deductions' => $delayDeductions,
                    'sick_leave_discount' => $sickDiscount,
                    'deductions' => $generalDeductions,
                    'financial_advance_deduction' => $advanceDeduction,
                    'net_salary' => $netSalary,
                    'currency' => $user->currency ?? 'USD',
                    'status' => 'processed',
                ]
            );

            if (empty($payroll->verification_token)) {
                $payroll->verification_token = bin2hex(random_bytes(32));
                $payroll->save();
            }

            $count++;
        }

        $this->auditLogger->log(
            eventType: 'PAYROLL_RUN_PROCESSED',
            user: $admin,
            details: "Processed payroll run for month {$payrollMonth} (Company ID: {$companyId}) applying attendance delay deductions and holiday 300% overtime."
        );

        return $count;
    }
}
