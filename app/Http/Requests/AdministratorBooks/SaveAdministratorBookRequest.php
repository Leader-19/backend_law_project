<?php

namespace App\Http\Requests\AdministratorBooks;

use Illuminate\Foundation\Http\FormRequest;

class SaveAdministratorBookRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:255'], 'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'administrator_book_category_id' => ['required', 'integer', 'exists:administrator_book_categories,id'], 'file' => ['nullable', 'file', 'max:20480'], 'plan_ids' => ['nullable', 'array'], 'plan_ids.*' => ['integer', 'exists:subscription_plans,id']];
    }
}
