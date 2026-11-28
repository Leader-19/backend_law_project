<?php

namespace App\Http\Requests\Payments;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['receipt_reference' => ['nullable', 'string', 'max:100'], 'review_note' => ['nullable', 'string', 'max:1000']]; }
}
