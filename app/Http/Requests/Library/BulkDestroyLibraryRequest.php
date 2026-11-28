<?php

namespace App\Http\Requests\Library;

use Illuminate\Foundation\Http\FormRequest;

class BulkDestroyLibraryRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['document_ids' => ['required', 'array', 'min:1'], 'document_ids.*' => ['string', 'exists:documents,uuid']]; }
}
