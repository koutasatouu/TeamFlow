<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\AddMemberRequest;
use App\Http\Requests\Project\UpdateMemberRequest;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectMemberController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Project $project): JsonResponse
    {
        $members = ProjectMember::where('project_id', $project->id)
            ->with('user:id,name,email')
            ->orderBy('id')
            ->get()
            ->map(fn ($m) => [
                'user_id' => $m->user_id, 'name' => $m->user->name, 'email' => $m->user->email,
                'role' => $m->role, 'joined_at' => $m->joined_at,
            ]);

        return response()->json(['data' => $members]);
    }

    public function store(AddMemberRequest $request, Project $project): JsonResponse
    {
        $user = User::where('email', strtolower($request->validated('email')))->where('is_active', true)->first();
        if (! $user) {
            return response()->json(['message' => 'Pengguna dengan email itu belum terdaftar.'], 404);
        }

        if (ProjectMember::where('project_id', $project->id)->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Pengguna sudah menjadi anggota project ini.'], 409);
        }

        ProjectMember::create([
            'project_id' => $project->id, 'user_id' => $user->id, 'role' => $request->validated('role'),
        ]);

        $this->logger->log($request, $project, 'member', $user->id, 'added', "{$user->name} ditambahkan sebagai {$request->validated('role')}");

        return response()->json(['data' => [
            'user_id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $request->validated('role'),
        ]], 201);
    }

    public function update(UpdateMemberRequest $request, Project $project, int $user): JsonResponse
    {
        $member = ProjectMember::where('project_id', $project->id)->where('user_id', $user)->first();
        if (! $member) {
            return response()->json(['message' => 'Anggota tidak ditemukan.'], 404);
        }
        if ($member->role === 'owner') {
            return response()->json(['message' => 'Peran owner tidak dapat diubah.'], 409);
        }

        $old = $member->role;
        $member->update(['role' => $request->validated('role')]);
        $this->logger->log($request, $project, 'member', $user, 'role_changed', 'Peran anggota diubah',
            ['before' => ['role' => $old], 'after' => ['role' => $member->role]]);

        return response()->json(['data' => ['user_id' => $user, 'role' => $member->role]]);
    }

    /** Owner boleh mengeluarkan siapa saja; anggota lain hanya boleh keluar sendiri. */
    public function destroy(Request $request, Project $project, int $user): JsonResponse
    {
        $isOwner = $request->attributes->get('project_role') === 'owner';
        if (! $isOwner && $user !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak punya akses untuk aksi ini di project tersebut.'], 403);
        }

        $member = ProjectMember::where('project_id', $project->id)->where('user_id', $user)->first();
        if (! $member) {
            return response()->json(['message' => 'Anggota tidak ditemukan.'], 404);
        }
        if ($member->role === 'owner') {
            return response()->json(['message' => 'Owner tidak dapat dikeluarkan dari project.'], 409);
        }

        $member->delete();
        $this->logger->log($request, $project, 'member', $user, 'removed', 'Anggota dikeluarkan');

        return response()->json(null, 204);
    }
}
