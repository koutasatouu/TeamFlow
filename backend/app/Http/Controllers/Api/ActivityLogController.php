<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        $f = $request->validate([
            'subject_type' => ['sometimes', 'in:project,member,column,task,comment'],
            'action' => ['sometimes', 'string', 'max:50'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $logs = ActivityLog::where('project_id', $project->id)
            ->when($f['subject_type'] ?? null, fn ($q, $v) => $q->where('subject_type', $v))
            ->when($f['action'] ?? null, fn ($q, $v) => $q->where('action', $v))
            ->with('user:id,name')
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate((int) ($f['per_page'] ?? 30));

        return response()->json($logs);
    }
}
