<?php

namespace App\Http\Requests\ActivityLogs;

use Illuminate\Foundation\Http\FormRequest;

class ActivityLogIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['per_page' => ['sometimes', 'integer', 'min:1', 'max:100'], 'action' => ['nullable', 'string', 'max:100'], 'search' => ['nullable', 'string', 'max:255'], 'user_id' => ['nullable', 'integer', 'exists:users,id']]; }
}
