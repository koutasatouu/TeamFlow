<?php

namespace App\Http\Requests\Project;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** PATCH boleh mengirim satu tanggal saja, jadi urutannya dicek bersama tanggal yang tersimpan. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $project = $this->route('project');
            if (! $project instanceof Project || $validator->errors()->isNotEmpty()) {
                return;
            }

            $start = $this->has('start_date') ? $this->input('start_date') : $project->start_date?->format('Y-m-d');
            $deadline = $this->has('deadline') ? $this->input('deadline') : $project->deadline?->format('Y-m-d');

            if ($start && $deadline && $deadline < $start) {
                $validator->errors()->add('deadline', 'Tenggat tidak boleh sebelum tanggal mulai.');
            }
        }];
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::in(Project::STATUSES)],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'deadline' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }
}
