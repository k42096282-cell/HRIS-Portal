<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class SyncAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'records' => ['required', 'array', 'min:1'],
            'records.*.employee_id' => ['required', 'exists:users,employee_id'],
            'records.*.date' => ['required', 'date'],
            'records.*.clock_in' => ['required', 'date_format:H:i'],
            'records.*.clock_out' => ['required', 'date_format:H:i'],
        ];
    }
}
