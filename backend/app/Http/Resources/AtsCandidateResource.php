<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AtsCandidateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'position_applied' => $this->position_applied,
            'resume_url' => $this->resume_url,
            'source' => $this->source,
            'status' => $this->status,
            'metadata_json' => $this->metadata_json,
            'converted_user_id' => $this->converted_user_id,
            'converted_at' => $this->converted_at,
            'created_at' => $this->created_at,
        ];
    }
}
