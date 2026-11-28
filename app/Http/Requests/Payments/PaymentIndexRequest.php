<?php

namespace App\Http\Requests\Payments;

use Illuminate\Foundation\Http\FormRequest;

class PaymentIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['status' => ['nullable', 'string', 'max:40'], 'search' => ['nullable', 'string', 'max:255']]; }
}
