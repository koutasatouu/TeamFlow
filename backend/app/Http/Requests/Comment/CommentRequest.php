<?php

namespace App\Http\Requests\Comment;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Post (POST) or edit (PATCH) a comment. */
class CommentRequest extends FormRequest
{
    use SanitizesInput;

    protected array $plainText = ['body'];

    public function authorize()
    {
        if ($comment = $this->route('comment')) {
            return Gate::inspect('update', $comment);
        }

        return Gate::inspect('contribute', $this->route('task')->project);
    }

    public function rules(): array
    {
        $rules = ['body' => ['required', 'string', 'min:1', 'max:5000']];

        if ($this->isMethod('post')) {
            $rules['parent_id'] = [
                'nullable', 'integer',
                Rule::exists('comments', 'id')
                    ->where('task_id', $this->route('task')->id)
                    ->whereNull('deleted_at'),
            ];
        }

        return $rules;
    }
}
