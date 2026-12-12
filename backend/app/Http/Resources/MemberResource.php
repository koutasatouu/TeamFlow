<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A project_members row with its user. */
class MemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'user' => new UserSummaryResource($this->whenLoaded('user')),
            'role' => $this->role,
            'joined_at' => $this->joined_at?->toIso8601String(),
        ];
    }
}
