<?php

namespace App\Http\Requests\AdministratorBooks;

use Illuminate\Foundation\Http\FormRequest;

class AdministratorBookIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['search' => ['nullable', 'string', 'max:255'], 'category_id' => ['nullable', 'integer', 'exists:administrator_book_categories,id']]; }
}
