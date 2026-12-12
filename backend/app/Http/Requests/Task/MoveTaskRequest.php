<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MoveTaskRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::inspect('update', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'column_id' => [
                'required', 'integer',
                Rule::exists('board_columns', 'id')->where('project_id', $this->route('task')->project_id),
            ],
            'position' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
