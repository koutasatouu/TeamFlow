<?php

namespace App\Http\Requests\Task;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';
        $projectId = $this->attributes->get('project')?->id;

        return [
            'title' => [$required, 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            // kolom harus milik project yang sama
            'column_id' => [$required, 'integer', Rule::exists('board_columns', 'id')->where('project_id', $projectId)],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'weight' => ['sometimes', 'integer', 'between:1,5'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
