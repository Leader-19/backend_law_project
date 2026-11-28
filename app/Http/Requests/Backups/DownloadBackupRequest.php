<?php

namespace App\Http\Requests\Backups;

use Illuminate\Foundation\Http\FormRequest;

class DownloadBackupRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['category_ids' => ['required', 'array', 'min:1', 'max:100'], 'category_ids.*' => ['integer', 'exists:categories,id'], 'include_database' => ['sometimes', 'boolean']]; }
}
