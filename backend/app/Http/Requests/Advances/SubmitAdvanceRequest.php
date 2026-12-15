<?php

namespace App\Http\Requests\Advances;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class SubmitAdvanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->user();
        $salary = (float)($user?->basic_salary ?? 0);
        $reqType = $this->input('request_type', 'advance');

        // Salary advance max 50% salary; Staff loan max 3x salary
        $maxAllowed = $reqType === 'loan'
            ? ($salary > 0 ? ($salary * 3.0) : 3000000)
            : ($salary > 0 ? ($salary * 0.50) : 500000);

        // Advance: 1 installment (deducted in same month); Loan: max 6 installments
        $maxInstallments = $reqType === 'loan' ? 6 : 1;

        return [
            'request_type' => ['required', 'in:advance,loan'],
            'requested_amount' => [
                'required',
                'numeric',
                'min:500',
                "max:{$maxAllowed}",
            ],
            'installments_count' => ['required', 'integer', 'min:1', "max:{$maxInstallments}"],
            'reason' => ['required', 'string', 'max:500'],
            'start_deduction_month' => ['required', 'regex:/^\d{4}-\d{2}(-\d{2})?$/'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Rule: No requests accepted after the 18th of each month (from 19th onwards)
            $dayOfMonth = Carbon::now()->day;
            if ($dayOfMonth >= 19) {
                $validator->errors()->add(
                    'requested_amount',
                    'عذراً، نظام التقديم على السلف والقروض مقفل لهذا الشهر. يستقبل النظام الطلبات حصراً بين 1 و 18 من كل شهر.'
                );
            }
        });
    }

    public function messages(): array
    {
        $salary = (float)($this->user()?->basic_salary ?? 0);
        $maxAllowed = $salary * 0.50;

        return [
            'requested_amount.max' => "Salary advance cannot exceed 50% of your basic salary (Maximum allowed: {$maxAllowed}).",
        ];
    }
}
