<?php

namespace App\Http\Requests\Project;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateProjectRequest extends FormRequest
{
    use SanitizesInput;

    protected array $plainText = ['name', 'description'];

    public function authorize()
    {
        return Gate::inspect('manage', $this->route('project'));
    }

    public function rules(): array
    {
        // Compare the deadline with the new start date, or the saved one.
        $start = $this->has('start_date') ? $this->input('start_date') : $this->route('project')->start_date?->toDateString();
        $deadlineRule = $start && strtotime((string) $start) ? 'after_or_equal:'.date('Y-m-d', strtotime((string) $start)) : null;

        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'status' => ['sometimes', 'required', 'in:active,archived'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'deadline' => array_filter(['sometimes', 'nullable', 'date', $deadlineRule]),
        ];
    }
}
