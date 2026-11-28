<?php

namespace App\Http\Requests\TextContent;

use Illuminate\Foundation\Http\FormRequest;

class ApiTextContentIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
        ];
    }
}
