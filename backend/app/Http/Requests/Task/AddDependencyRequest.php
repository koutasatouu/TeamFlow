<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AddDependencyRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::inspect('update', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'depends_on_task_id' => [
                'required', 'integer',
                Rule::exists('tasks', 'id')
                    ->where('project_id', $this->route('task')->project_id)
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    public function messages(): array
    {
        return ['depends_on_task_id.exists' => 'The task to wait on must be in the same project.'];
    }
}
