<?php

namespace App\Http\Requests\Categories;

use Illuminate\Foundation\Http\FormRequest;

class BulkDestroyCategoriesRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return ['ids' => ['required', 'array', 'min:1', 'max:50'], 'ids.*' => ['integer', 'distinct', 'exists:categories,id']];
    }
}
