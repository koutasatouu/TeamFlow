<?php

namespace App\Http\Middleware;

use App\Models\Project;
use App\Models\ProjectMember;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian: ->middleware('project.role:member') pada route yang punya parameter {project}.
 * Urutan peran: viewer < member < owner. Bukan anggota atau peran kurang => 403.
 */
class EnsureProjectRole
{
    private const RANK = ['viewer' => 1, 'member' => 2, 'owner' => 3];

    public function handle(Request $request, Closure $next, string $minRole = 'viewer'): Response
    {
        $param = $request->route('project');
        $project = $param instanceof Project ? $param : Project::find($param);

        if (! $project) {
            return response()->json(['message' => 'Project tidak ditemukan.'], 404);
        }

        $role = ProjectMember::where('project_id', $project->id)
            ->where('user_id', $request->user()->id)
            ->value('role');

        if (! $role || (self::RANK[$role] ?? 0) < self::RANK[$minRole]) {
            return response()->json(['message' => 'Anda tidak punya akses untuk aksi ini di project tersebut.'], 403);
        }

        $request->attributes->set('project', $project);
        $request->attributes->set('project_role', $role);

        return $next($request);
    }
}
