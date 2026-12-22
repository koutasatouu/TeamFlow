<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);

        $rows = Project::query()
            ->join('project_members', 'project_members.project_id', '=', 'projects.id')
            ->where('project_members.user_id', $request->user()->id)
            ->select('projects.*', 'project_members.role as my_role')
            ->orderByDesc('projects.updated_at')
            ->paginate((int) $request->query('per_page', 15));

        return response()->json($rows);
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = DB::transaction(function () use ($request) {
            $project = new Project($request->validated());
            $project->owner_id = $request->user()->id;
            $project->save();

            ProjectMember::create([
                'project_id' => $project->id, 'user_id' => $project->owner_id, 'role' => 'owner',
            ]);

            foreach ([['To Do', false], ['In Progress', false], ['Done', true]] as $i => [$name, $done]) {
                $col = new BoardColumn(['name' => $name, 'position' => $i, 'is_done_column' => $done]);
                $col->project_id = $project->id;
                $col->save();
            }

            return $project;
        });

        $this->logger->log($request, $project, 'project', $project->id, 'created', "Project \"{$project->name}\" dibuat");

        $project->refresh()->load('columns')->setAttribute('my_role', 'owner');

        return response()->json(['data' => $project], 201);
    }

    public function show(Request $request, Project $project): JsonResponse
    {
        $project->load(['owner:id,name,email', 'columns']);
        $project->setAttribute('my_role', $request->attributes->get('project_role'));

        return response()->json(['data' => $project]);
    }

    public function update(StoreProjectRequest $request, Project $project): JsonResponse
    {
        $project->fill($request->validated());
        $changes = $project->getDirty();
        $before = array_intersect_key($project->getOriginal(), $changes);
        $project->save();

        if ($changes) {
            $this->logger->log($request, $project, 'project', $project->id, 'updated', 'Project diperbarui',
                ['before' => $before, 'after' => $changes]);
        }

        return response()->json(['data' => $project]);
    }

    public function destroy(Request $request, Project $project): JsonResponse
    {
        $this->logger->log($request, $project, 'project', $project->id, 'deleted', "Project \"{$project->name}\" dihapus");
        $project->delete();

        return response()->json(null, 204);
    }
}
