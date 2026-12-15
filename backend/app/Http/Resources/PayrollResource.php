<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayrollResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'payroll_month' => $this->payroll_month,
            'basic_salary' => $this->basic_salary,
            'allowances' => $this->allowances,
            'overtime' => $this->overtime,
            'holiday_overtime_pay' => $this->holiday_overtime_pay ?? 0.00,
            'deductions' => $this->deductions,
            'delay_deductions' => $this->delay_deductions ?? 0.00,
            'sick_leave_discount' => $this->sick_leave_discount ?? 0.00,
            'financial_advance_deduction' => $this->financial_advance_deduction,
            'net_salary' => $this->net_salary,
            'currency' => $this->currency ?? 'USD',
            'net_salary_formatted' => ($this->currency === 'SYP' ? 'ل.س ' : '$ ') . number_format((float)$this->net_salary, 2),
            'status' => $this->status,
            'paid_at' => $this->paid_at,
            'verification_token' => $this->verification_token,
        ];
    }
}
