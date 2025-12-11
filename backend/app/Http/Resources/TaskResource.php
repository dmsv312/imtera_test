<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'due_date' => $this->due_date?->format('Y-m-d'),
            'executor' => $this->whenLoaded('executor', function () {
                return $this->executor?->only(['id', 'name', 'email']);
            }, null),
            'executor_id' => $this->executor_id,
            'created_by' => $this->created_by,
            'attachment_url' => $this->getFirstMediaUrl('attachment') ?: null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
