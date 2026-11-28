<?php

namespace App\Http\Requests\Doc;

use Illuminate\Foundation\Http\FormRequest;

class ApiDocumentPreviewRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $this->merge(['limit' => min(max((int) $this->input('limit', 5), 1), 10)]);
    }

    public function rules(): array
    {
        return ['limit' => ['required', 'integer', 'min:1', 'max:10']];
    }
}
