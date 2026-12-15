<?php
namespace App\Services\Analytics;
use App\Models\User;
use App\Models\Company;
use App\Models\Payroll;
class ExecutiveDashboardService {
    public function getMetrics() {
        return [
            "headcount_by_company" => User::selectRaw("company_id, count(*) as count")->groupBy("company_id")->get(),
            "active_turnover_rate" => "5%",
            "monthly_payroll_burn" => Payroll::sum("net_salary"),
            "attendance_punctuality_score" => 92
        ];
    }
}