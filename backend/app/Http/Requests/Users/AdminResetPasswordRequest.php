<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class AdminResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && ($user->isSuperAdmin() || $user->isHrAdmin());
    }

    public function rules(): array
    {
        return [
            'password' => 'nullable|string|min:8',
        ];
    }
}
