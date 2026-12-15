<?php

namespace App\Http\Requests\Leaves;

use Illuminate\Foundation\Http\FormRequest;

class SubmitLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'exists:users,id'],
            'leave_type' => ['required', 'string', 'in:annual,sick,sick_uncertified,unpaid,emergency,maternity,paternity,bereavement,marriage,hajj'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'fraction_type' => ['nullable', 'string', 'in:full_day,half_day_start,half_day_end,quarter_day'],
            'certified_medical' => ['nullable', 'boolean'],
            'child_birth_order' => ['nullable', 'integer', 'min:1', 'max:10'],
            'kinship_degree' => ['nullable', 'integer', 'min:1', 'max:4'],
            'reason' => ['nullable', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }
}
