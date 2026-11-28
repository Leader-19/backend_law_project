<?php

namespace App\Http\Requests\TextContent;

use Illuminate\Foundation\Http\FormRequest;

class BulkDestroyTextContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct', 'exists:text_contents,id'],
        ];
    }
}
