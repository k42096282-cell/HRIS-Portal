<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OvertimeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => new UserResource($this->whenLoaded('user')),
            'company_id' => $this->company_id,
            'company' => new CompanyResource($this->whenLoaded('company')),
            'submitted_by' => $this->submitted_by,
            'submitter' => new UserResource($this->whenLoaded('submitter')),
            'overtime_date' => $this->overtime_date?->format('Y-m-d'),
            'hours' => (float)$this->hours,
            'reason' => $this->reason,
            'status' => $this->status,
            'manager_id' => $this->manager_id,
            'manager' => new UserResource($this->whenLoaded('manager')),
            'manager_approved_at' => $this->manager_approved_at?->toISOString(),
            'higher_manager_id' => $this->higher_manager_id,
            'higher_manager' => new UserResource($this->whenLoaded('higherManager')),
            'higher_manager_approved_at' => $this->higher_manager_approved_at?->toISOString(),
            'hr_id' => $this->hr_id,
            'hr' => new UserResource($this->whenLoaded('hr')),
            'hr_approved_at' => $this->hr_approved_at?->toISOString(),
            'compensation_type' => $this->compensation_type,
            'cash_amount' => $this->cash_amount ? (float)$this->cash_amount : null,
            'leave_days_added' => $this->leave_days_added ? (float)$this->leave_days_added : null,
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
