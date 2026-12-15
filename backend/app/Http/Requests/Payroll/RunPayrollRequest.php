<?php

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;

class RunPayrollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payroll_month' => ['required', 'date_format:Y-m'],
            'company_id' => ['required', 'exists:companies,id'],
        ];
    }
}
