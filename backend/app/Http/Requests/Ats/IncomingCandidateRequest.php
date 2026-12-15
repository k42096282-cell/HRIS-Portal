<?php

namespace App\Http\Requests\Ats;

use Illuminate\Foundation\Http\FormRequest;

class IncomingCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Webhook endpoint, open
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string'],
            'email' => ['required', 'email', 'unique:ats_candidates,email'],
            'phone' => ['nullable', 'string'],
            'position_applied' => ['required', 'string'],
            'resume_url' => ['nullable', 'url'],
            'source' => ['required', 'string'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
