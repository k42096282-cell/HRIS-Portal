<?php

namespace App\Http\Requests\Overtime;

use Illuminate\Foundation\Http\FormRequest;

class StoreOvertimeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'user_id' => 'nullable|exists:users,id',
            'overtime_date' => 'required|date',
            'hours' => 'required|numeric|min:2', // الحد الأدنى ساعتين
            'reason' => 'required|string|min:5|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'hours.min' => 'يجب ألا يقل طلب ساعات العمل الإضافي عن ساعتين كحد أدنى.',
            'hours.required' => 'يرجى تحديد عدد ساعات العمل الإضافي.',
            'reason.required' => 'يرجى توضيح سبب وأعمال الساعات الإضافية.',
        ];
    }
}
