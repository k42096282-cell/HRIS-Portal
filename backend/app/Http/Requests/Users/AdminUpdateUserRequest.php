<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminUpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) return false;

        $isHrAdmin = $user->isSuperAdmin() || $user->isHrAdmin();
        if (!$isHrAdmin) return false;

        // isSuperAdmin() for locked fields (salary, employee_id); isHrAdmin() for other fields.
        if ($this->has('basic_salary') || $this->has('employee_id')) {
            return $user->isSuperAdmin();
        }

        return true;
    }

    public function rules(): array
    {
        $userToUpdate = $this->route('user');
        return [
            'name' => 'nullable|string|max:255',
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($userToUpdate)],
            'employee_id' => ['nullable', 'string', Rule::unique('users', 'employee_id')->ignore($userToUpdate)],
            'company_id' => 'nullable|exists:companies,id',
            'position_id' => 'nullable|exists:positions,id',
            'role_id' => 'nullable|exists:roles,id',
            'basic_salary' => 'nullable|numeric|min:0',
            'hire_date' => 'nullable|date',
            'password' => 'nullable|string|min:8',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
            'emergency_contact' => 'nullable|array',
            'emergency_contact.name' => 'nullable|string|max:255',
            'emergency_contact.relationship' => 'nullable|string|max:100',
            'emergency_contact.phone' => 'nullable|string|max:50',
            'emergency_contact.notes' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'bus_route' => 'nullable|string|max:150',
            'is_bus_supervisor' => 'nullable|boolean',
            'is_hazardous_remote_duty' => 'nullable|boolean',
            'is_managerial_shift' => 'nullable|boolean',
            'status' => 'nullable|in:active,inactive,on_leave',
            'currency' => 'nullable|in:USD,SYP',
            'direct_manager_id' => 'nullable|exists:users,id',
            'job_title_registry_id' => 'nullable|exists:job_titles_registry,id',
            'administration' => 'nullable|string|max:150',
            'department' => 'nullable|string|max:150',
            'section' => 'nullable|string|max:150',
            'unit' => 'nullable|string|max:150',
            'job_grade' => 'nullable|string|max:50',
            'biometric_user_id' => ['nullable', 'string', 'max:100', Rule::unique('users', 'biometric_user_id')->ignore($userToUpdate)],
            'individual_permissions_json' => 'nullable|array',
        ];
    }
}
