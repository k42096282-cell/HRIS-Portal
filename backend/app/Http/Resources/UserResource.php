<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'name' => $this->name,
            'email' => $this->email,
            'company_id' => $this->company_id,
            'company' => new CompanyResource($this->whenLoaded('company')),
            'position_id' => $this->position_id,
            'position' => new PositionResource($this->whenLoaded('position')),
            'role_id' => $this->role_id,
            'role' => new RoleResource($this->whenLoaded('role')),
            'phone' => $this->phone,
            'address' => $this->address,
            'emergency_contact' => $this->emergency_contact,
            'avatar' => $this->avatar,
            'currency' => $this->currency ?? 'USD',
            'birth_date' => $this->birth_date?->format('Y-m-d') ?? ($this->birth_date ? substr((string)$this->birth_date, 0, 10) : null),
            'bus_route' => $this->bus_route,
            'is_bus_supervisor' => (bool)$this->is_bus_supervisor,
            'is_hazardous_remote_duty' => (bool)$this->is_hazardous_remote_duty,
            'is_managerial_shift' => (bool)$this->is_managerial_shift,
            'basic_salary' => $this->when($request->user()?->isHrAdmin() || $request->user()?->id === $this->id, $this->basic_salary),
            'salary_formatted' => $this->when($request->user()?->isHrAdmin() || $request->user()?->id === $this->id, number_format((float)$this->basic_salary, 2)),
            'hire_date' => $this->hire_date?->format('Y-m-d'),
            'status' => $this->status,
            'individual_permissions_json' => $this->individual_permissions_json ?? [],
            'all_permissions' => $this->getAllPermissions(),
            'direct_manager_id' => $this->direct_manager_id,
            'direct_manager' => new UserResource($this->whenLoaded('directManager')),
            'job_title_registry_id' => $this->job_title_registry_id,
            'job_title_registry' => $this->whenLoaded('jobTitleRegistry'),
            'administration' => $this->administration,
            'department' => $this->department,
            'section' => $this->section,
            'unit' => $this->unit,
            'job_grade' => $this->job_grade,
            'biometric_user_id' => $this->biometric_user_id,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
