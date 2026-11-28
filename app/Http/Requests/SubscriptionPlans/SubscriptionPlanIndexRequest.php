<?php

namespace App\Http\Requests\SubscriptionPlans;

use Illuminate\Foundation\Http\FormRequest;

class SubscriptionPlanIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return ['status' => ['nullable', 'string', 'in:active,pending,cancelled,expired']];
    }
}
