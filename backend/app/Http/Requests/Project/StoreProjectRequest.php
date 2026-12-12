<?php

namespace App\Http\Requests\Project;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    use SanitizesInput;

    protected array $plainText = ['name', 'description'];

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['nullable', 'date'],
            'deadline' => array_filter(['nullable', 'date', $this->filled('start_date') ? 'after_or_equal:start_date' : null]),
        ];
    }
}
