<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateMemberRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::inspect('manage', $this->route('project'));
    }

    public function rules(): array
    {
        return [
            'role' => ['required', 'in:member,viewer'],
        ];
    }
}
