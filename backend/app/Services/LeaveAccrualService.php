<?php

namespace App\Services;

use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class LeaveAccrualService
{
    /**
     * Official Syrian Public Holidays (Reference list)
     */
    public const PUBLIC_HOLIDAYS_MM_DD = [
        '01-01', // New Year
        '03-08', // Revolution Day
        '03-21', // Mother's Day
        '04-17', // Independence Day
        '05-01', // Labor Day
        '05-06', // Martyrs' Day
        '10-06', // Tishreen Liberation Day
        '12-25', // Christmas Day
    ];

    /**
     * Syrian Labor Law No. 17 (2010) Art. 167:
     * - Probation (first 3 months): 3 workdays broken up.
     * - 1 to 5 years service: 14 workdays.
     * - 5 to 10 years service: 21 workdays.
     * - 10+ years service OR Age >= 50: 30 workdays.
     * - Hazardous / Remote Duty Flag: +7 additional workdays.
     */
    public function calculateAnnualLeaveEntitlement(User $user, ?Carbon $asOfDate = null): array
    {
        $asOf = $asOfDate ?? Carbon::now();
        $hireDate = Carbon::parse($user->hire_date);
        $yearsOfService = $hireDate->diffInYears($asOf);
        $monthsOfService = $hireDate->diffInMonths($asOf);

        $age = $user->birth_date ? Carbon::parse($user->birth_date)->diffInYears($asOf) : 30;

        $baseDays = 14;
        $tierName = '1_to_5_years';

        if ($monthsOfService < 3) {
            $baseDays = 3;
            $tierName = 'probation_3_months';
        } elseif ($yearsOfService >= 10 || $age >= 50) {
            $baseDays = 30;
            $tierName = '10_years_or_age_50';
        } elseif ($yearsOfService >= 5) {
            $baseDays = 21;
            $tierName = '5_to_10_years';
        } else {
            $baseDays = 14;
            $tierName = '1_to_5_years';
        }

        // Hazardous / Remote Duty addition (+7 days)
        $hazardousBonus = $user->is_hazardous_remote_duty ? 7 : 0;
        $totalEntitlement = $baseDays + $hazardousBonus;

        return [
            'base_days' => $baseDays,
            'hazardous_bonus' => $hazardousBonus,
            'total_allocated' => $totalEntitlement,
            'tier_name' => $tierName,
            'years_of_service' => $yearsOfService,
            'age' => $age,
        ];
    }

    /**
     * Compute deductible business days excluding Fridays and Official Holidays.
     * Fractional Deductions:
     * - Full day = 1.0 day
     * - Half day (4 hours) = 0.5 day (Strictly at start or end of shift)
     * - Quarter day (2 hours) = 0.25 day (During working shift)
     */
    public function calculateDeductibleDays(string $startDateStr, string $endDateStr, string $fractionType = 'full_day'): float
    {
        $start = Carbon::parse($startDateStr);
        $end = Carbon::parse($endDateStr);

        // If fractional request on a single day
        if ($fractionType === 'half_day_start' || $fractionType === 'half_day_end') {
            return 0.5;
        }

        if ($fractionType === 'quarter_day') {
            return 0.25;
        }

        // Full days calculation excluding Fridays and Public Holidays
        $period = CarbonPeriod::create($start, $end);
        $deductibleDays = 0.0;

        foreach ($period as $date) {
            // Exclude Fridays (weekly rest day)
            if ($date->dayOfWeek === Carbon::FRIDAY) {
                continue;
            }

            // Exclude Syrian Public Holidays
            $mmDd = $date->format('m-d');
            if (in_array($mmDd, self::PUBLIC_HOLIDAYS_MM_DD, true)) {
                continue;
            }

            $deductibleDays += 1.0;
        }

        return $deductibleDays;
    }

    /**
     * Special & Emergency Leaves Engine per Syrian Labor Law:
     * - Certified Sick: First 90 days @ 70% basic pay, next 90 days @ 80% basic pay.
     * - Uncertified Sick: Max 4 days per year without medical report.
     * - Maternity: 1st child = 120 days, 2nd child = 90 days, 3rd child = 75 days (Fully paid after 6 months service).
     * - Paternity: 4 workdays fully paid (No deduction from annual).
     * - Bereavement: 1st/2nd degree = 5 days; 3rd/4th degree = 3 days.
     * - Marriage: 7 continuous days (once in tenure).
     * - Hajj/Umrah: 30 consecutive paid days (service >= 5 years, once in tenure).
     * - Unpaid: max 30 days per year (excluded from EOSG).
     */
    public function evaluateSpecialLeave(User $user, string $type, array $params = []): array
    {
        $hireDate = Carbon::parse($user->hire_date);
        $serviceMonths = $hireDate->diffInMonths(Carbon::now());
        $serviceYears = $hireDate->diffInYears(Carbon::now());

        switch ($type) {
            case 'sick_certified':
                $days = $params['days'] ?? 1;
                $priorSickDaysThisYear = (int) Leave::where('user_id', $user->id)
                    ->where('leave_type', 'sick')
                    ->where('certified_medical', true)
                    ->whereYear('start_date', Carbon::now()->year)
                    ->where('status', 'approved')
                    ->sum('days_count');

                $payRate = 0.70;
                if ($priorSickDaysThisYear >= 90) {
                    $payRate = 0.80;
                }

                return [
                    'allowed' => true,
                    'pay_percentage' => $payRate * 100,
                    'deduct_from_annual' => false,
                    'notes' => "Certified sick leave: paid at {$payRate}% basic wage.",
                ];

            case 'sick_uncertified':
                $uncertifiedDaysUsed = (int) Leave::where('user_id', $user->id)
                    ->where('leave_type', 'sick')
                    ->where('certified_medical', false)
                    ->whereYear('start_date', Carbon::now()->year)
                    ->where('status', 'approved')
                    ->sum('days_count');

                $requested = $params['days'] ?? 1;
                if (($uncertifiedDaysUsed + $requested) > 4) {
                    return [
                        'allowed' => false,
                        'message' => 'Maximum uncertified sick leave without medical report is 4 days per year.',
                    ];
                }
                return [
                    'allowed' => true,
                    'pay_percentage' => 100,
                    'deduct_from_annual' => false,
                    'remaining_uncertified' => 4 - ($uncertifiedDaysUsed + $requested),
                ];

            case 'maternity':
                if ($serviceMonths < 6) {
                    return [
                        'allowed' => false,
                        'message' => 'Maternity leave requires at least 6 months of continuous service.',
                    ];
                }
                $birthOrder = $params['child_birth_order'] ?? 1;
                $maternityDays = match ($birthOrder) {
                    1 => 120,
                    2 => 90,
                    default => 75,
                };
                return [
                    'allowed' => true,
                    'allocated_days' => $maternityDays,
                    'pay_percentage' => 100,
                    'deduct_from_annual' => false,
                ];

            case 'paternity':
                return [
                    'allowed' => true,
                    'allocated_days' => 4,
                    'pay_percentage' => 100,
                    'deduct_from_annual' => false,
                ];

            case 'bereavement':
                $degree = $params['kinship_degree'] ?? 1;
                $days = ($degree <= 2) ? 5 : 3;
                return [
                    'allowed' => true,
                    'allocated_days' => $days,
                    'pay_percentage' => 100,
                    'deduct_from_annual' => false,
                ];

            case 'marriage':
                $priorMarriageLeave = Leave::where('user_id', $user->id)
                    ->where('leave_type', 'marriage')
                    ->where('status', 'approved')
                    ->exists();

                if ($priorMarriageLeave) {
                    return [
                        'allowed' => false,
                        'message' => 'Marriage leave is granted only once during employee tenure.',
                    ];
                }
                return [
                    'allowed' => true,
                    'allocated_days' => 7,
                    'pay_percentage' => 100,
                    'deduct_from_annual' => false,
                ];

            case 'hajj':
                if ($serviceYears < 5) {
                    return [
                        'allowed' => false,
                        'message' => 'Hajj leave requires at least 5 years of service with the company.',
                    ];
                }
                $priorHajj = Leave::where('user_id', $user->id)
                    ->where('leave_type', 'hajj')
                    ->where('status', 'approved')
                    ->exists();

                if ($priorHajj) {
                    return [
                        'allowed' => false,
                        'message' => 'Hajj leave is granted only once during employee tenure.',
                    ];
                }
                return [
                    'allowed' => true,
                    'allocated_days' => 30,
                    'pay_percentage' => 100,
                    'deduct_from_annual' => false,
                ];

            case 'unpaid':
                $days = $params['days'] ?? 1;
                if ($days > 30) {
                    return [
                        'allowed' => false,
                        'message' => 'Unpaid leave cannot exceed 30 consecutive days per year.',
                    ];
                }
                return [
                    'allowed' => true,
                    'allocated_days' => $days,
                    'pay_percentage' => 0,
                    'deduct_from_annual' => false,
                    'notes' => 'Excluded from End of Service Gratuity service calculations.',
                ];

            default:
                return ['allowed' => true, 'pay_percentage' => 100, 'deduct_from_annual' => true];
        }
    }

    /**
     * Holiday Overtime Multiplier Engine:
     * Working on official public holidays or weekly rest days pays normal wage + 200% = 300% total rate.
     */
    public function calculateHolidayOvertimeRate(Carbon $date): array
    {
        $isFriday = ($date->dayOfWeek === Carbon::FRIDAY);
        $isPublicHoliday = in_array($date->format('m-d'), self::PUBLIC_HOLIDAYS_MM_DD, true);

        if ($isFriday || $isPublicHoliday) {
            return [
                'is_holiday_work' => true,
                'rate_multiplier' => 3.00, // 300% total
                'base_multiplier' => 1.00,
                'premium_multiplier' => 2.00,
                'description' => 'Work on public holiday / weekly rest day (300% wage rate per Syrian Labor Law).',
            ];
        }

        return [
            'is_holiday_work' => false,
            'rate_multiplier' => 1.00,
            'base_multiplier' => 1.00,
            'premium_multiplier' => 0.00,
            'description' => 'Regular working day.',
        ];
    }
}
