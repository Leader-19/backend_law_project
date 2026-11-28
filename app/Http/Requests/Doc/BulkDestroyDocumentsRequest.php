<?php

namespace App\Http\Requests\Doc;

use Illuminate\Foundation\Http\FormRequest;

class BulkDestroyDocumentsRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['ids' => ['required', 'array', 'min:1', 'max:100'], 'ids.*' => ['integer', 'distinct', 'exists:documents,id']]; }
}
