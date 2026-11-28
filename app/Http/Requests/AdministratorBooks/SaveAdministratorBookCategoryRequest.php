<?php

namespace App\Http\Requests\AdministratorBooks;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAdministratorBookCategoryRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        $category = $this->route('administrator_book_category');
        $id = is_object($category) ? $category->getKey() : $category;
        return ['name' => ['required', 'string', 'max:255', Rule::unique('administrator_book_categories', 'name')->ignore($id)], 'description' => ['nullable', 'string']];
    }
}
