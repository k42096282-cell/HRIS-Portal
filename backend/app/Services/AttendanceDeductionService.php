<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\BusDelayReport;
use App\Models\User;
use Carbon\Carbon;

class AttendanceDeductionService
{
    public const MONTHLY_GRACE_PERIOD_MINUTES = 30;
    public const MAX_FORGOTTEN_PUNCHES_PER_MONTH = 2;

    /**
     * Standard Shifts:
     * Sunday - Thursday: 08:30 - 16:30 (8h)
     * Saturday: 08:30 - 13:30 (4h / 0.5 workday)
     * Friday: Weekend / Off
     * Manager Flexible: 08:30 - 09:30 check-in allowed provided 8h is completed
     */
    public function getExpectedShift(User $user, Carbon $date): array
    {
        $dayOfWeek = $date->dayOfWeek; // 0=Sunday, 5=Friday, 6=Saturday

        if ($dayOfWeek === Carbon::FRIDAY) {
            return [
                'is_workday' => false,
                'is_half_day' => false,
                'start' => null,
                'end' => null,
                'required_hours' => 0.0,
            ];
        }

        if ($dayOfWeek === Carbon::SATURDAY) {
            return [
                'is_workday' => true,
                'is_half_day' => true,
                'start' => '08:30',
                'end' => '13:30',
                'required_hours' => 4.0,
            ];
        }

        // Sunday through Thursday (8:30 to 16:30)
        return [
            'is_workday' => true,
            'is_half_day' => false,
            'start' => '08:30',
            'end' => '16:30',
            'required_hours' => 8.0,
            'is_managerial_window' => (bool)$user->is_managerial_shift,
        ];
    }

    /**
     * Calculate monthly accumulated grace minutes used so far in month.
     */
    public function getMonthlyGraceUsed(int $userId, string $month): int
    {
        return (int) Attendance::where('user_id', $userId)
            ->where('date', 'like', "{$month}-%")
            ->sum('grace_minutes_used');
    }

    /**
     * Compute delay, grace consumption, and wage penalty tiers.
     */
    public function processPunch(User $user, string $dateStr, ?string $clockIn, ?string $clockOut, bool $isBusDelayed = false): array
    {
        $date = Carbon::parse($dateStr);
        $month = $date->format('Y-m');
        $shift = $this->getExpectedShift($user, $date);

        if (!$shift['is_workday'] || !$clockIn) {
            return [
                'delay_minutes' => 0,
                'grace_used' => 0,
                'remaining_grace' => self::MONTHLY_GRACE_PERIOD_MINUTES - $this->getMonthlyGraceUsed($user->id, $month),
                'deduction_hours' => 0.0,
                'deduction_amount' => 0.0,
                'penalty_tier' => 'none',
                'warning_triggered' => false,
            ];
        }

        // Parse actual clock in
        $actualIn = Carbon::parse("{$dateStr} {$clockIn}");
        $expectedIn = Carbon::parse("{$dateStr} {$shift['start']}");

        // Managerial Flexible Window Check:
        // Positions with managerial role can check-in between 08:30 and 09:30 if 8 hours completed
        if ($user->is_managerial_shift && $clockOut) {
            $actualOut = Carbon::parse("{$dateStr} {$clockOut}");
            $workedHours = $actualOut->diffInMinutes($actualIn) / 60.0;
            $flexibleDeadline = Carbon::parse("{$dateStr} 09:30");

            if ($actualIn->lte($flexibleDeadline) && $workedHours >= $shift['required_hours']) {
                return [
                    'delay_minutes' => 0,
                    'grace_used' => 0,
                    'remaining_grace' => self::MONTHLY_GRACE_PERIOD_MINUTES - $this->getMonthlyGraceUsed($user->id, $month),
                    'deduction_hours' => 0.0,
                    'deduction_amount' => 0.0,
                    'penalty_tier' => 'manager_flexible_excused',
                    'warning_triggered' => false,
                ];
            }
        }

        // Bus delay waiver:
        if ($isBusDelayed) {
            return [
                'delay_minutes' => 0,
                'grace_used' => 0,
                'remaining_grace' => self::MONTHLY_GRACE_PERIOD_MINUTES - $this->getMonthlyGraceUsed($user->id, $month),
                'deduction_hours' => 0.0,
                'deduction_amount' => 0.0,
                'penalty_tier' => 'bus_delayed_waived',
                'warning_triggered' => false,
            ];
        }

        // Calculate gross late minutes
        $grossLateMinutes = max(0, $expectedIn->diffInMinutes($actualIn, false));

        if ($grossLateMinutes <= 0) {
            return [
                'delay_minutes' => 0,
                'grace_used' => 0,
                'remaining_grace' => self::MONTHLY_GRACE_PERIOD_MINUTES - $this->getMonthlyGraceUsed($user->id, $month),
                'deduction_hours' => 0.0,
                'deduction_amount' => 0.0,
                'penalty_tier' => 'none',
                'warning_triggered' => false,
            ];
        }

        // Grace Period Pool: 30 minutes cumulative per month
        $alreadyUsedGrace = $this->getMonthlyGraceUsed($user->id, $month);
        $availableGrace = max(0, self::MONTHLY_GRACE_PERIOD_MINUTES - $alreadyUsedGrace);

        $graceToConsume = min($grossLateMinutes, $availableGrace);
        $remainingGrace = $availableGrace - $graceToConsume;

        // Unexcused net delay minutes after grace
        $netDelayMinutes = $grossLateMinutes - $graceToConsume;

        // Penalty Tiers (The Bridge Co. Attendance Policy & Syrian Labor Law)
        // Hourly wage formula: (basic_salary / 30 / 8)
        $hourlyWage = ((float)$user->basic_salary) / 30.0 / 8.0;

        $deductionHours = 0.0;
        $penaltyTier = 'none';
        $warningTriggered = false;

        if ($netDelayMinutes >= 10 && $netDelayMinutes <= 20) {
            // Tier 1: 10-20 min delay -> Deduct 1 hour basic wage
            $deductionHours = 1.0;
            $penaltyTier = 'tier_1_1hr';
        } elseif ($netDelayMinutes >= 21 && $netDelayMinutes <= 30) {
            // Tier 2: 21-30 min delay -> Deduct 2 hours basic wage
            $deductionHours = 2.0;
            $penaltyTier = 'tier_2_2hrs';
        } elseif ($netDelayMinutes >= 31 && $netDelayMinutes <= 50) {
            // Tier 3: 31-50 min delay -> Deduct 0.5 workday (4 hours)
            $deductionHours = 4.0;
            $penaltyTier = 'tier_3_half_day';
        } elseif ($netDelayMinutes >= 51) {
            // Tier 4: 51-60+ min delay -> Deduct 1 full workday (8 hours) + Verbal warning
            $deductionHours = 8.0;
            $penaltyTier = 'tier_4_full_day_warning';
            $warningTriggered = true;
        }

        $deductionAmount = round($deductionHours * $hourlyWage, 2);

        return [
            'gross_late_minutes' => $grossLateMinutes,
            'grace_used' => $graceToConsume,
            'remaining_grace' => $remainingGrace,
            'net_delay_minutes' => $netDelayMinutes,
            'deduction_hours' => $deductionHours,
            'deduction_amount' => $deductionAmount,
            'penalty_tier' => $penaltyTier,
            'warning_triggered' => $warningTriggered,
        ];
    }

    /**
     * Apply Bus Delay Waiver to all affected employees for a given date.
     */
    public function applyBusDelayWaiver(BusDelayReport $report): int
    {
        $userIds = $report->affected_user_ids ?? [];
        if (empty($userIds) && $report->route_name) {
            $userIds = User::where('bus_route', $report->route_name)->pluck('id')->toArray();
        }

        $updatedCount = 0;
        foreach ($userIds as $uid) {
            $attendance = Attendance::where('user_id', $uid)
                ->where('date', $report->date)
                ->first();

            if ($attendance) {
                $attendance->update([
                    'is_bus_delayed' => true,
                    'delay_deduction_hours' => 0.00,
                    'delay_deduction_amount' => 0.00,
                    'status' => 'present',
                ]);
                $updatedCount++;
            }
        }

        return $updatedCount;
    }
}
