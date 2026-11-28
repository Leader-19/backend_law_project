<?php

namespace App\Http\Requests\Doc;

use Illuminate\Foundation\Http\FormRequest;

class InitChunkedUploadRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['filename' => ['required', 'string', 'max:255'], 'total_size' => ['required', 'integer', 'min:1', 'max:2147483648'], 'total_chunks' => ['required', 'integer', 'min:1', 'max:410']]; }
}
