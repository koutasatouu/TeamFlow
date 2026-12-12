<?php

namespace App\Http\Requests\Project;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Create (POST) or edit (PATCH) a board column. */
class ColumnRequest extends FormRequest
{
    use SanitizesInput;

    protected array $plainText = ['name'];

    public function authorize()
    {
        $project = $this->route('project') ?? $this->route('column')->project;

        return Gate::inspect('manage', $project);
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'min:1', 'max:100'],
            'position' => ['sometimes', 'integer', 'min:0', 'max:1000'],
            'is_done_column' => ['sometimes', 'boolean'],
        ];
    }
}
