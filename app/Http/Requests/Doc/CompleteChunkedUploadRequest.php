<?php

namespace App\Http\Requests\Doc;

use Illuminate\Foundation\Http\FormRequest;

class CompleteChunkedUploadRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['doc_name' => ['required', 'string', 'max:255'], 'doc_title' => ['required', 'string', 'max:255'], 'category_id' => ['required', 'exists:categories,id'], 'description' => ['nullable', 'string', 'max:500']]; }
}
