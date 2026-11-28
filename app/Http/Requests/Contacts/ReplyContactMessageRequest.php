<?php

namespace App\Http\Requests\Contacts;

use Illuminate\Foundation\Http\FormRequest;

class ReplyContactMessageRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['admin_reply' => ['required', 'string', 'max:5000']]; }
}
