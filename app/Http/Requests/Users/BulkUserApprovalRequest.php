<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class BulkUserApprovalRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ];
    }
}
