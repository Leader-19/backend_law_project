<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class GoogleAuthRedirectRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'source' => ['nullable', 'string', 'in:backend,frontend'],
            'frontend_url' => ['nullable', 'url', 'max:2048'],
        ];
    }
}
