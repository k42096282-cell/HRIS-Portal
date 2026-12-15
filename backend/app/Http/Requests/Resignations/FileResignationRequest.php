<?php

namespace App\Http\Requests\Resignations;

use Illuminate\Foundation\Http\FormRequest;

class FileResignationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'requested_last_working_day' => ['required', 'date', 'after:today'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
