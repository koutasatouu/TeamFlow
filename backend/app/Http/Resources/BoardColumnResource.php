<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BoardColumnResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'name' => $this->name,
            'position' => $this->position,
            'is_done_column' => $this->is_done_column,
            'tasks' => TaskResource::collection($this->whenLoaded('tasks')),
        ];
    }
}
