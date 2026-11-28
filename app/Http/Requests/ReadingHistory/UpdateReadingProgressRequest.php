<?php

namespace App\Http\Requests\ReadingHistory;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReadingProgressRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['document_id' => ['required', 'exists:documents,id'], 'last_page' => ['required', 'integer', 'min:1'], 'total_pages' => ['required', 'integer', 'min:1']]; }
}
