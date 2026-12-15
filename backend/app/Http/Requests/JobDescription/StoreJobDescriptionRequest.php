<?php

namespace App\Http\Requests\JobDescription;

use Illuminate\Foundation\Http\FormRequest;

class StoreJobDescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isHrAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'position_id' => ['required', 'exists:positions,id'],
            'content_markdown' => ['nullable', 'string'],
            'key_responsibilities' => ['nullable', 'array'],
            'key_responsibilities.*' => ['string'],
            'required_skills' => ['nullable', 'array'],
            'required_skills.*' => ['string'],
        ];
    }
}
