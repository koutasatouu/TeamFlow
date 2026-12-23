<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Board\ColumnRequest;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BoardColumnController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /** Papan lengkap: kolom beserta task di dalamnya. */
    public function index(Project $project): JsonResponse
    {
        $columns = $project->columns()->with('tasks.assignees:id,name')->get();

        return response()->json(['data' => $columns]);
    }

    public function store(ColumnRequest $request, Project $project): JsonResponse
    {
        $column = new BoardColumn($request->validated());
        $column->project_id = $project->id;
        if (! $request->has('position')) {
            $column->position = ((int) $project->columns()->max('position')) + 1;
        }
        $column->save();
        $column->refresh(); // muat nilai bawaan database (is_done_column)

        $this->logger->log($request, $project, 'column', $column->id, 'created', "Kolom \"{$column->name}\" dibuat");

        return response()->json(['data' => $column], 201);
    }

    public function update(ColumnRequest $request, Project $project, int $column): JsonResponse
    {
        $col = $this->find($project, $column);
        $col->fill($request->validated())->save();
        $this->logger->log($request, $project, 'column', $col->id, 'updated', "Kolom \"{$col->name}\" diperbarui");

        return response()->json(['data' => $col]);
    }

    public function destroy(Request $request, Project $project, int $column): JsonResponse
    {
        $col = $this->find($project, $column);
        if ($col->tasks()->exists()) {
            return response()->json(['message' => 'Kolom masih berisi task. Pindahkan atau hapus task-nya dulu.'], 409);
        }

        $col->delete();
        $this->logger->log($request, $project, 'column', $column, 'deleted', "Kolom \"{$col->name}\" dihapus");

        return response()->json(null, 204);
    }

    private function find(Project $project, int $id): BoardColumn
    {
        return BoardColumn::where('project_id', $project->id)->findOrFail($id);
    }
}
