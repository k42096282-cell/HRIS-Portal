<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && ($user->isSuperAdmin() || $user->isHrAdmin());
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'employee_id' => 'required|string|unique:users,employee_id',
            'company_id' => 'required|exists:companies,id',
            'position_id' => 'required|exists:positions,id',
            'role_id' => 'required|exists:roles,id',
            'basic_salary' => 'required|numeric|min:0',
            'hire_date' => 'required|date',
            'password' => 'required|string|min:8',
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
            'status' => 'in:active,inactive,on_leave',
            'currency' => 'in:USD,SYP',
            'direct_manager_id' => 'nullable|exists:users,id',
            'job_title_registry_id' => 'nullable|exists:job_titles_registry,id',
            'administration' => 'nullable|string|max:150',
            'department' => 'nullable|string|max:150',
            'section' => 'nullable|string|max:150',
            'unit' => 'nullable|string|max:150',
            'job_grade' => 'nullable|string|max:50',
            'biometric_user_id' => 'nullable|string|max:100|unique:users,biometric_user_id',
            'individual_permissions_json' => 'nullable|array',
        ];
    }
}
