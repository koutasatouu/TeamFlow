<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\AddMemberRequest;
use App\Http\Requests\Project\UpdateMemberRequest;
use App\Http\Resources\MemberResource;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProjectMemberController extends Controller
{
    public function index(Project $project): AnonymousResourceCollection
    {
        Gate::authorize('view', $project);

        $members = $project->memberships()->with('user')
            ->orderByRaw("CASE role WHEN 'owner' THEN 0 WHEN 'member' THEN 1 ELSE 2 END")
            ->orderBy('joined_at')
            ->get();

        return MemberResource::collection($members);
    }

    /** Add a registered user by email as member or viewer. */
    public function store(AddMemberRequest $request, Project $project): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->firstOrFail();

        if ($project->memberships()->where('user_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'This user is already in the project.']);
        }

        $member = $project->memberships()->create([
            'user_id' => $user->id,
            'role' => $request->validated('role'),
        ]);

        return (new MemberResource($member->load('user')))->response()->setStatusCode(201);
    }

    public function update(UpdateMemberRequest $request, Project $project, User $user): MemberResource
    {
        $member = $this->findMember($project, $user);
        $this->guardOwner($member, 'The owner role cannot be changed.');

        $member->update(['role' => $request->validated('role')]);

        if ($member->role === 'viewer') {
            $this->unassignFromTasks($project, $user);
        }

        return new MemberResource($member->load('user'));
    }

    /** The owner removes someone, or a member or viewer leaves on their own. */
    public function destroy(Request $request, Project $project, User $user): JsonResponse
    {
        if ($request->user()->isNot($user)) {
            Gate::authorize('manage', $project);
        } else {
            Gate::authorize('view', $project);
        }

        $member = $this->findMember($project, $user);
        $this->guardOwner($member, 'The owner cannot be removed from the project.');

        DB::transaction(function () use ($member, $project, $user) {
            $this->unassignFromTasks($project, $user);
            $member->delete();
        });

        return response()->json(['message' => 'Member removed.']);
    }

    private function findMember(Project $project, User $user): ProjectMember
    {
        Gate::authorize('view', $project);

        return $project->memberships()->where('user_id', $user->id)->firstOrFail();
    }

    private function guardOwner(ProjectMember $member, string $message): void
    {
        if ($member->role === 'owner') {
            throw ValidationException::withMessages(['role' => $message]);
        }
    }

    /** Viewers and former members no longer hold tasks in this project. */
    private function unassignFromTasks(Project $project, User $user): void
    {
        DB::table('task_assignees')
            ->where('user_id', $user->id)
            ->whereIn('task_id', $project->tasks()->withTrashed()->select('id'))
            ->delete();
    }
}
