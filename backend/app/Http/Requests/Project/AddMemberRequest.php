<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AddMemberRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::inspect('manage', $this->route('project'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => mb_strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::exists('users', 'email')->whereNull('deleted_at')->where('is_active', true),
            ],
            'role' => ['required', 'in:member,viewer'],
        ];
    }

    public function messages(): array
    {
        return ['email.exists' => 'No active account uses this email. Ask them to register first.'];
    }
}
