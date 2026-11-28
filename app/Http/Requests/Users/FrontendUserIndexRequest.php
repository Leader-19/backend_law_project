<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class FrontendUserIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $this->merge(['per_page' => min(max((int) $this->input('per_page', 10), 5), 100)]);
    }

    public function rules(): array
    {
        return ['per_page' => ['required', 'integer', 'min:5', 'max:100'], 'search' => ['nullable', 'string', 'max:255']];
    }
}
