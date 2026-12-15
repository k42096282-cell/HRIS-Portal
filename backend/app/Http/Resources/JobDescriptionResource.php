<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobDescriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position_id' => $this->position_id,
            'position_title' => $this->position?->title,
            'department_name' => $this->position?->department?->name,
            'company_name' => $this->position?->department?->company?->name,
            'content_markdown' => $this->content_markdown,
            'key_responsibilities' => $this->key_responsibilities ?? [],
            'required_skills' => $this->required_skills ?? [],
            'file_url' => $this->file_url,
            'file_name' => $this->file_name,
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
