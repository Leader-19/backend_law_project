<?php

namespace App\Http\Requests\AdministratorBooks;

use Illuminate\Foundation\Http\FormRequest;

class AdministratorBookCategoryIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['search' => ['nullable', 'string', 'max:255']]; }
}
