<?php

namespace App\Http\Requests\Categories;

use Illuminate\Foundation\Http\FormRequest;

class CategoryIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:5', 'max:50'],
            'parent_ids' => ['sometimes', 'array'],
            'parent_ids.*' => ['integer', 'exists:categories,id'],
        ];
    }
}
