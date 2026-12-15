<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $userId = $request->user()?->id;

        return [
            'id' => $this->id,
            'company' => new CompanyResource($this->whenLoaded('company')),
            'author' => new UserResource($this->whenLoaded('author')),
            'title' => $this->title,
            'summary' => $this->summary,
            'content' => $this->content,
            'category' => $this->category ?? 'circular',
            'priority' => $this->priority,
            'pdf_file_url' => $this->pdf_file_url,
            'pdf_file_name' => $this->pdf_file_name,
            'image_url' => $this->image_url,
            'requires_acknowledgement' => (bool)$this->requires_acknowledgement,
            'published_at' => $this->published_at,
            'date' => $this->published_at ? $this->published_at->format('Y-m-d') : ($this->created_at ? $this->created_at->format('Y-m-d') : null),
            'is_read_by_current_user' => $userId ? $this->readByUser($userId) : false,
            'read_count' => $this->reads()->count(),
            'created_at' => $this->created_at,
        ];
    }
}
