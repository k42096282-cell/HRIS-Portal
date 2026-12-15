<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResignationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'notice_date' => $this->notice_date ? $this->notice_date->format('Y-m-d') : null,
            'requested_last_working_day' => $this->requested_last_working_day ? $this->requested_last_working_day->format('Y-m-d') : null,
            'approved_last_working_day' => $this->approved_last_working_day ? $this->approved_last_working_day->format('Y-m-d') : null,
            'reason' => $this->reason,
            'clearance_checklist_json' => $this->clearance_checklist_json ?? [
                'it' => false,
                'finance' => false,
                'hr' => false,
                'assets' => false,
                'operations' => false,
            ],
            'assets_returned_json' => $this->assets_returned_json ?? [],
            'assets_confirmed_at' => $this->assets_confirmed_at,
            'eosg_amount' => $this->eosg_amount ? (float)$this->eosg_amount : 0.00,
            'status' => $this->status,
            'created_at' => $this->created_at,
        ];
    }
}
