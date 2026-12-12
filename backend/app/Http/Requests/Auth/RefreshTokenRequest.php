<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RefreshTokenRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'refresh_token' => [$this->routeIs('auth.refresh') ? 'required' : 'nullable', 'string', 'size:64'],
        ];
    }
}
