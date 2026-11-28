<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;

class CategoryManagementIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'per_page' => min(max((int) $this->input('per_page', 10), 5), 50),
            'page' => max((int) $this->input('page', 1), 1),
            'search' => trim((string) $this->input('search', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:5', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable'],
        ];
    }
}
