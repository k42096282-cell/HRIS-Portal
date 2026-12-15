<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'date' => $this->date,
            'clock_in' => $this->clock_in,
            'clock_out' => $this->clock_out,
            'work_hours' => $this->work_hours,
            'overtime_hours' => $this->overtime_hours,
            'status' => $this->status,
            'delay_minutes' => $this->delay_minutes ?? 0,
            'grace_minutes_used' => $this->grace_minutes_used ?? 0,
            'delay_deduction_hours' => $this->delay_deduction_hours ?? 0.00,
            'delay_deduction_amount' => $this->delay_deduction_amount ?? 0.00,
            'is_bus_delayed' => (bool)($this->is_bus_delayed ?? false),
            'is_forgotten_punch' => (bool)($this->is_forgotten_punch ?? false),
            'is_holiday_work' => (bool)($this->is_holiday_work ?? false),
        ];
    }
}
