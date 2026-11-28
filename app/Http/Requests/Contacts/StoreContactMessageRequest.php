<?php

namespace App\Http\Requests\Contacts;

use Illuminate\Foundation\Http\FormRequest;

class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['subject' => ['required', 'string', 'max:255'], 'message' => ['required', 'string', 'max:5000'], 'guest_name' => ['nullable', 'string', 'max:255'], 'guest_email' => ['nullable', 'email', 'max:255']]; }
}
