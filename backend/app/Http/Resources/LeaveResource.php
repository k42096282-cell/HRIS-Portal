<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaveResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'leave_type' => $this->leave_type,
            'fraction_type' => $this->fraction_type ?? 'full_day',
            'start_date' => $this->start_date ? $this->start_date->format('Y-m-d') : null,
            'end_date' => $this->end_date ? $this->end_date->format('Y-m-d') : null,
            'days_count' => (float)$this->days_count,
            'certified_medical' => (bool)($this->certified_medical ?? false),
            'child_birth_order' => $this->child_birth_order,
            'kinship_degree' => $this->kinship_degree,
            'reason' => $this->reason,
            'attachment_path' => $this->attachment_path,
            'attachment_url' => $this->attachment_path ? asset('storage/' . $this->attachment_path) : null,
            'status' => $this->status,
            'approval_tier' => $this->approval_tier ?? 'supervisor',
            'direct_manager_approved_at' => $this->direct_manager_approved_at,
            'direct_manager_approved_by' => $this->direct_manager_approved_by,
            'hr_approved_at' => $this->hr_approved_at,
            'hr_approved_by' => $this->hr_approved_by,
            'reflected_in_attendance' => (bool)$this->reflected_in_attendance,
            'supervisor' => new UserResource($this->whenLoaded('supervisor')),
            'supervisor_approved_at' => $this->supervisor_approved_at,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at,
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at,
        ];
    }
}
