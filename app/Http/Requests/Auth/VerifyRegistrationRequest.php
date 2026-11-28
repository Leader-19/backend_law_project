<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyRegistrationRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['registration_token' => ['required', 'string'], 'code' => ['required', 'string', 'digits:6'], 'device_name' => ['nullable', 'string', 'max:255']]; }
}
