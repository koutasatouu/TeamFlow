<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Project;
use Illuminate\Http\Request;

class ActivityLogger
{
    /** @param array<string, mixed>|null $properties nilai sebelum/sesudah perubahan */
    public function log(Request $request, Project $project, string $subjectType, ?int $subjectId, string $action, ?string $description = null, ?array $properties = null): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $request->user()?->id,
            'project_id' => $project->id,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'action' => $action,
            'description' => $description,
            'properties' => $properties,
            'ip_address' => $request->ip(),
        ]);
    }
}
