<?php

namespace Database\Seeders;

use App\Models\BoardColumn;
use App\Models\Comment;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TaskAssignee;
use App\Models\TaskDependency;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk pengembangan lokal. Semua akun memakai password "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::create(['name' => 'Budi Owner', 'email' => 'owner@teamflow.test', 'password' => 'password']);
        $member = User::create(['name' => 'Siti Member', 'email' => 'member@teamflow.test', 'password' => 'password']);
        $viewer = User::create(['name' => 'Andi Viewer', 'email' => 'viewer@teamflow.test', 'password' => 'password']);

        $project = new Project([
            'name' => 'Proyek Akhir PWD',
            'description' => 'Papan kerja contoh untuk TeamFlow.',
            'status' => 'active',
            'start_date' => now()->toDateString(),
            'deadline' => now()->addMonth()->toDateString(),
        ]);
        $project->owner_id = $owner->id;
        $project->save();

        foreach ([[$owner, 'owner'], [$member, 'member'], [$viewer, 'viewer']] as [$user, $role]) {
            ProjectMember::create(['project_id' => $project->id, 'user_id' => $user->id, 'role' => $role]);
        }

        $columns = [];
        foreach ([['To Do', false], ['In Progress', false], ['Done', true]] as $i => [$name, $done]) {
            $col = new BoardColumn(['name' => $name, 'position' => $i, 'is_done_column' => $done]);
            $col->project_id = $project->id;
            $col->save();
            $columns[] = $col;
        }

        $samples = [
            [0, 'Rancang ERD', 'high', 3],
            [0, 'Buat migration', 'medium', 2],
            [1, 'Implementasi login JWT', 'urgent', 5],
            [2, 'Setup repositori', 'low', 1],
        ];
        foreach ($samples as $pos => [$colIndex, $title, $priority, $weight]) {
            $task = new Task([
                'title' => $title, 'priority' => $priority, 'weight' => $weight,
                'position' => $pos, 'due_date' => now()->addWeek()->toDateString(),
            ]);
            $task->project_id = $project->id;
            $task->column_id = $columns[$colIndex]->id;
            $task->created_by = $owner->id;
            if ($columns[$colIndex]->is_done_column) {
                $task->completed_at = now();
                $task->completed_by = $member->id;
            }
            $task->save();
        }

        // Penugasan dan dependensi contoh: "Buat migration" menunggu "Rancang ERD".
        $tasks = Task::where('project_id', $project->id)->orderBy('position')->get();
        foreach ([[$tasks[0], $owner], [$tasks[1], $member], [$tasks[2], $member]] as [$task, $user]) {
            TaskAssignee::create(['task_id' => $task->id, 'user_id' => $user->id, 'assigned_by' => $owner->id]);
        }
        TaskDependency::create(['task_id' => $tasks[1]->id, 'depends_on_task_id' => $tasks[0]->id]);

        $first = Task::where('project_id', $project->id)->first();
        $comment = new Comment(['body' => 'Mulai dari tabel inti dulu ya.']);
        $comment->task_id = $first->id;
        $comment->user_id = $member->id;
        $comment->save();
    }
}
