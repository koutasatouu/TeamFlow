<?php

namespace App\Services;

use App\Models\Project;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kontribusi tiap anggota di sebuah project, dihitung dengan beberapa query agregat.
 *
 * Task selesai dikreditkan ke assignee-nya, atau ke orang yang menyelesaikannya
 * bila tidak ada assignee. Bobot task dibagi rata ke assignee, sehingga porsi
 * semua anggota berjumlah 100%. Task dianggap tepat waktu bila selesai pada atau
 * sebelum due date; task tanpa due date dihitung terpisah dan tidak masuk
 * persentase tepat waktu.
 */
class ContributionReport
{
    public function build(Project $project, ?CarbonImmutable $from, ?CarbonImmutable $to): array
    {
        $members = $project->memberships()->with('user:id,name,email')->get();
        $credits = $this->credits($project, $from, $to);
        $comments = $this->countBy(
            DB::table('comments')
                ->join('tasks', 'tasks.id', '=', 'comments.task_id')
                ->where('tasks.project_id', $project->id)
                ->whereNull('comments.deleted_at')
                ->whereNull('tasks.deleted_at'),
            'comments.user_id', 'comments.created_at', $from, $to,
        );
        $activities = $this->countBy(
            DB::table('activity_logs')->where('project_id', $project->id),
            'user_id', 'created_at', $from, $to,
        );

        $totalWeight = (float) $credits->sum('weight');

        $rows = $members->map(function ($member) use ($credits, $comments, $activities, $totalWeight) {
            $c = $credits->get($member->user_id);
            $onTime = (int) ($c->on_time ?? 0);
            $late = (int) ($c->late ?? 0);
            $weight = round((float) ($c->weight ?? 0), 2);

            return [
                'user' => $member->user->only('id', 'name', 'email'),
                'role' => $member->role,
                'tasks_completed' => (int) ($c->tasks ?? 0),
                'weight_completed' => $weight,
                'weight_share_percent' => $totalWeight > 0 ? round($weight / $totalWeight * 100, 1) : 0.0,
                'on_time' => $onTime,
                'late' => $late,
                'without_due_date' => (int) ($c->no_due ?? 0),
                'on_time_rate_percent' => $onTime + $late > 0 ? round($onTime / ($onTime + $late) * 100, 1) : null,
                'comments' => (int) ($comments[$member->user_id] ?? 0),
                'activities' => (int) ($activities[$member->user_id] ?? 0),
            ];
        })
            ->sortBy([['weight_completed', 'desc'], ['tasks_completed', 'desc'], ['user.name', 'asc']])
            ->values();

        return [
            'period' => ['from' => $from?->toDateString(), 'to' => $to?->toDateString()],
            'summary' => $this->summary($project, $from, $to, $totalWeight),
            'members' => $rows,
        ];
    }

    /** Per user: tasks finished, weight earned, on time, late, no due date. */
    private function credits(Project $project, ?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        $finished = fn (Builder $q) => $this->period(
            $q->where('t.project_id', $project->id)->whereNull('t.deleted_at')->whereNotNull('t.completed_at'),
            't.completed_at', $from, $to,
        );
        $assigneeCount = '(SELECT COUNT(*) FROM task_assignees x WHERE x.task_id = t.id)';

        $assigned = DB::table('tasks as t')
            ->join('task_assignees as ta', 'ta.task_id', '=', 't.id')
            ->tap($finished)
            ->selectRaw("ta.user_id, t.weight * 1.0 / $assigneeCount as weight, t.due_date, t.completed_at");

        $unassigned = DB::table('tasks as t')
            ->tap($finished)
            ->whereNotNull('t.completed_by')
            ->whereRaw("$assigneeCount = 0")
            ->selectRaw('t.completed_by as user_id, t.weight * 1.0 as weight, t.due_date, t.completed_at');

        $day = $this->dateOf('c.completed_at');

        return DB::query()
            ->fromSub($assigned->unionAll($unassigned), 'c')
            ->groupBy('c.user_id')
            ->selectRaw("c.user_id,
                COUNT(*) as tasks,
                SUM(c.weight) as weight,
                SUM(CASE WHEN c.due_date IS NOT NULL AND $day <= c.due_date THEN 1 ELSE 0 END) as on_time,
                SUM(CASE WHEN c.due_date IS NOT NULL AND $day > c.due_date THEN 1 ELSE 0 END) as late,
                SUM(CASE WHEN c.due_date IS NULL THEN 1 ELSE 0 END) as no_due")
            ->get()
            ->keyBy('user_id');
    }

    private function summary(Project $project, ?CarbonImmutable $from, ?CarbonImmutable $to, float $creditedWeight): array
    {
        $today = now()->toDateString();

        $all = DB::table('tasks')
            ->where('project_id', $project->id)
            ->whereNull('deleted_at')
            ->selectRaw('COUNT(*) as total,
                SUM(CASE WHEN completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN completed_at IS NULL AND due_date < ? THEN 1 ELSE 0 END) as overdue,
                SUM(CASE WHEN completed_at IS NULL AND started_at IS NOT NULL THEN 1 ELSE 0 END) as in_progress,
                COALESCE(SUM(weight), 0) as total_weight,
                COALESCE(SUM(CASE WHEN completed_at IS NOT NULL THEN weight ELSE 0 END), 0) as completed_weight', [$today])
            ->first();

        $completedInPeriod = $this->period(
            DB::table('tasks')->where('project_id', $project->id)->whereNull('deleted_at')->whereNotNull('completed_at'),
            'completed_at', $from, $to,
        )->count();

        return [
            'total_tasks' => (int) $all->total,
            'completed_tasks' => (int) $all->completed,
            'in_progress_tasks' => (int) $all->in_progress,
            'overdue_tasks' => (int) $all->overdue,
            'completion_rate_percent' => $all->total > 0 ? round($all->completed / $all->total * 100, 1) : 0.0,
            'total_weight' => (int) $all->total_weight,
            'completed_weight' => (int) $all->completed_weight,
            'completed_in_period' => $completedInPeriod,
            'credited_weight_in_period' => round($creditedWeight, 2),
        ];
    }

    /** @return Collection<int, int> count keyed by user id */
    private function countBy(Builder $query, string $userColumn, string $dateColumn, ?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return $this->period($query, $dateColumn, $from, $to)
            ->whereNotNull($userColumn)
            ->groupBy($userColumn)
            ->selectRaw("$userColumn as user_id, COUNT(*) as total")
            ->pluck('total', 'user_id');
    }

    private function period(Builder $query, string $column, ?CarbonImmutable $from, ?CarbonImmutable $to): Builder
    {
        return $query
            ->when($from, fn ($q) => $q->where($column, '>=', $from->startOfDay()))
            ->when($to, fn ($q) => $q->where($column, '<=', $to->endOfDay()));
    }

    private function dateOf(string $column): string
    {
        return DB::getDriverName() === 'sqlite' ? "date($column)" : "CAST($column AS DATE)";
    }
}
