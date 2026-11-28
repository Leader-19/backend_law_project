<?php

namespace App\Http\Requests\Categories;

use Illuminate\Foundation\Http\FormRequest;

class CategoryUserIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['per_page' => ['sometimes', 'integer', 'min:5', 'max:50'], 'search' => ['nullable', 'string', 'max:255']]; }
}
