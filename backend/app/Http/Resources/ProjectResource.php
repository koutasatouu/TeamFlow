<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'start_date' => $this->start_date?->toDateString(),
            'deadline' => $this->deadline?->toDateString(),
            'my_role' => $this->roleOf($request->user()),
            'owner' => new UserSummaryResource($this->whenLoaded('owner')),
            'members_count' => $this->whenCounted('memberships'),
            'tasks_count' => $this->whenCounted('tasks'),
            'columns' => BoardColumnResource::collection($this->whenLoaded('columns')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
