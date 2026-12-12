<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\ColumnRequest;
use App\Http\Resources\BoardColumnResource;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BoardColumnController extends Controller
{
    public function __construct(private ActivityLogger $activity) {}

    /** The kanban board: every column with its tasks in order. */
    public function index(Project $project): AnonymousResourceCollection
    {
        Gate::authorize('view', $project);

        $columns = $project->columns()
            ->with(['tasks' => fn ($q) => $q->with(['assignees', 'creator'])->withCount('comments')])
            ->get();

        return BoardColumnResource::collection($columns);
    }

    public function store(ColumnRequest $request, Project $project): JsonResponse
    {
        $column = $project->columns()->create($request->validated() + [
            'position' => (int) $project->columns()->max('position') + 1,
        ]);

        $this->activity->log($project, 'column.created', $column,
            "{$this->activity->actorName()} added the column \"{$column->name}\".");

        return (new BoardColumnResource($column))->response()->setStatusCode(201);
    }

    public function update(ColumnRequest $request, BoardColumn $column): BoardColumnResource
    {
        $before = $column->getAttributes();
        $column->update($request->validated());

        if ($changes = $this->activity->changes($column, $before)) {
            $this->activity->log($column->project, 'column.updated', $column,
                "{$this->activity->actorName()} updated the column \"{$column->name}\".", $changes);
        }

        return new BoardColumnResource($column);
    }

    /** Only an empty column can be deleted, and a board keeps at least one. */
    public function destroy(BoardColumn $column): JsonResponse
    {
        Gate::authorize('manage', $column->project);

        if ($column->tasks()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['column' => 'Move or delete the tasks in this column first.']);
        }

        if ($column->project->columns()->count() <= 1) {
            throw ValidationException::withMessages(['column' => 'A board needs at least one column.']);
        }

        $this->activity->log($column->project, 'column.deleted', $column,
            "{$this->activity->actorName()} deleted the column \"{$column->name}\".");
        $column->delete();

        return response()->json(['message' => 'Column deleted.']);
    }
}
