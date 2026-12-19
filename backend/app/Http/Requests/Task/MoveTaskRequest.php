<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $projectId = $this->attributes->get('project')?->id;

        return [
            'column_id' => ['required', 'integer', Rule::exists('board_columns', 'id')->where('project_id', $projectId)],
            'position' => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
