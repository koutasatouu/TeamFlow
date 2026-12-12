<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function __construct(private ActivityLogger $activity) {}

    public const DEFAULT_COLUMNS = [
        ['name' => 'To Do', 'is_done_column' => false],
        ['name' => 'In Progress', 'is_done_column' => false],
        ['name' => 'Done', 'is_done_column' => true],
    ];

    /** Projects the user belongs to, newest first. ?status=active|archived */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['status' => ['sometimes', 'in:active,archived']]);

        $projects = $request->user()->projects()
            ->with(['owner', 'memberships'])
            ->withCount(['memberships', 'tasks'])
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest('projects.created_at')
            ->get();

        return ProjectResource::collection($projects);
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = DB::transaction(function () use ($request) {
            $project = Project::create($request->validated() + ['owner_id' => $request->user()->id]);

            $project->memberships()->create(['user_id' => $request->user()->id, 'role' => 'owner']);

            foreach (self::DEFAULT_COLUMNS as $position => $column) {
                $project->columns()->create($column + ['position' => $position]);
            }

            $this->activity->log($project, 'project.created', $project,
                "{$this->activity->actorName()} created the project \"{$project->name}\".");

            return $project;
        });

        return $this->show($project)->response()->setStatusCode(201);
    }

    public function show(Project $project): ProjectResource
    {
        Gate::authorize('view', $project);

        return new ProjectResource(
            $project->load(['owner', 'memberships', 'columns'])->loadCount(['memberships', 'tasks'])
        );
    }

    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        $before = $project->getAttributes();
        $project->update($request->validated());

        if ($changes = $this->activity->changes($project, $before)) {
            $this->activity->log($project, 'project.updated', $project,
                "{$this->activity->actorName()} updated the project.", $changes);
        }

        return $this->show($project);
    }

    /** Soft delete: the data stays in the database. */
    public function destroy(Project $project): JsonResponse
    {
        Gate::authorize('delete', $project);

        $this->activity->log($project, 'project.deleted', $project,
            "{$this->activity->actorName()} deleted the project \"{$project->name}\".");
        $project->delete();

        return response()->json(['message' => 'Project deleted.']);
    }
}
