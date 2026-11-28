<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class UserCategoryIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return ['per_page' => ['sometimes', 'integer', 'min:5', 'max:100'], 'search' => ['nullable', 'string', 'max:255']];
    }
}
