<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaveBalanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'leave_type' => $this->leave_type,
            'year' => $this->year,
            'allocated_days' => $this->allocated_days,
            'used_days' => $this->used_days,
            'pending_days' => $this->pending_days,
            'remaining' => $this->allocated_days - $this->used_days - $this->pending_days,
        ];
    }
}
