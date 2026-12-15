<?php

namespace App\Actions\Resignations;

use App\Models\User;
use Carbon\Carbon;

class CalculateEosgAction
{
    public function execute(User $user): float
    {
        if (!$user->hire_date || !$user->basic_salary) {
            return 0.0;
        }

        $hireDate = Carbon::parse($user->hire_date);
        $yearsOfService = $hireDate->diffInYears(now()) + ($hireDate->diffInMonths(now()) % 12) / 12;

        $basicSalary = $user->basic_salary;

        $eosg = 0;

        // First 5 years: half-month salary per year
        $firstPeriod = min($yearsOfService, 5);
        $eosg += $firstPeriod * ($basicSalary / 2);

        // After 5 years: full-month salary per year
        if ($yearsOfService > 5) {
            $secondPeriod = $yearsOfService - 5;
            $eosg += $secondPeriod * $basicSalary;
        }

        return round($eosg, 2);
    }
}
