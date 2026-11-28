<?php

namespace App\Http\Requests\ActivityLogs;

use Illuminate\Foundation\Http\FormRequest;

class RecordActivityIssueRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['description' => ['required', 'string', 'max:1000'], 'severity' => ['required', 'string', 'in:critical,warning,info'], 'details' => ['nullable', 'array']]; }
}
