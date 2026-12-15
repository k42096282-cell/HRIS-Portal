<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PositionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'department_id' => $this->department_id,
            'department' => $this->whenLoaded('department', fn() => [
                'id' => $this->department->id,
                'name' => $this->department->name,
                'company_id' => $this->department->company_id,
            ]),
            'reports_to_position_id' => $this->reports_to_position_id,
            'reports_to' => $this->whenLoaded('reportsTo', fn() => [
                'id' => $this->reportsTo->id,
                'title' => $this->reportsTo->title,
            ]),
        ];
    }
}
