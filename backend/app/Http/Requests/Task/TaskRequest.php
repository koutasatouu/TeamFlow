<?php

namespace App\Http\Requests\Task;

use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Create (POST) or edit (PATCH) a task. Moving a task between columns is a
 * separate step, so column_id is only accepted when creating.
 */
class TaskRequest extends FormRequest
{
    use SanitizesInput;

    protected array $plainText = ['title', 'description'];

    public function project(): Project
    {
        return $this->route('project') ?? $this->route('task')->project;
    }

    public function authorize()
    {
        return Gate::inspect('contribute', $this->project());
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $required = $creating ? 'required' : 'sometimes';
        $projectId = $this->project()->id;

        $rules = [
            'title' => [$required, 'string', 'min:2', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'priority' => ['sometimes', 'required', Rule::in(Task::PRIORITIES)],
            'weight' => ['sometimes', 'required', 'integer', 'between:1,5'],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'assignee_ids' => ['sometimes', 'array', 'max:20'],
            'assignee_ids.*' => [
                'integer', 'distinct',
                // Only people who work on the project can be assigned.
                Rule::exists('project_members', 'user_id')
                    ->where('project_id', $projectId)
                    ->whereIn('role', ['owner', 'member']),
            ],
        ];

        if ($creating) {
            $rules['column_id'] = [
                'sometimes', 'integer',
                Rule::exists('board_columns', 'id')->where('project_id', $projectId),
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['assignee_ids.*.exists' => 'Each assignee must be an owner or member of this project.'];
    }
}
