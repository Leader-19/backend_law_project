<?php

namespace App\Http\Requests\Doc;

use Illuminate\Foundation\Http\FormRequest;

class DocumentIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['per_page' => ['sometimes', 'integer', 'min:5', 'max:50'], 'page' => ['sometimes', 'integer', 'min:1'], 'search' => ['nullable', 'string', 'max:255'], 'search_type' => ['nullable', 'string', 'in:all,title,name,description'], 'category_id' => ['nullable', 'integer', 'exists:categories,id'], 'category_ids' => ['nullable', 'array'], 'category_ids.*' => ['integer', 'exists:categories,id']];
    }
}
