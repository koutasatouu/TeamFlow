<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Records who did what in a project, and when. Updates store the changed
 * fields as before and after values in properties.
 */
class ActivityLogger
{
    private const IGNORED = ['updated_at', 'created_at', 'deleted_at', 'position'];

    public function __construct(private Request $request) {}

    public function log(Project $project, string $action, ?Model $subject, string $description, array $properties = []): ActivityLog
    {
        return ActivityLog::create([
            'project_id' => $project->id,
            'user_id' => $this->request->user()?->id,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'action' => $action,
            'description' => $description,
            'properties' => $properties ?: null,
            'ip_address' => $this->request->ip(),
        ]);
    }

    /** Before and after values of the fields the last save changed. */
    public function changes(Model $model, array $before): array
    {
        $after = collect($model->getChanges())->except(self::IGNORED);

        if ($after->isEmpty()) {
            return [];
        }

        return [
            'before' => $after->keys()->mapWithKeys(fn ($key) => [$key => $this->plain($before[$key] ?? null)])->all(),
            'after' => $after->map(fn ($value) => $this->plain($value))->all(),
        ];
    }

    private function plain(mixed $value): mixed
    {
        return $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i:s') : $value;
    }

    public function actorName(): string
    {
        return $this->request->user()?->name ?? 'System';
    }
}
