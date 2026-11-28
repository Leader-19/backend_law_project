<?php

namespace App\Http\Requests\ActivityLogs;

use Illuminate\Foundation\Http\FormRequest;

class BulkDestroyActivityLogsRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer', 'distinct', 'exists:activity_logs,id']]; }
}
