<?php

namespace App\Http\Requests\Contacts;

use Illuminate\Foundation\Http\FormRequest;

class ContactMessageIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['status' => ['nullable', 'string', 'in:all,open,replied,closed'], 'search' => ['nullable', 'string', 'max:255']]; }
}
