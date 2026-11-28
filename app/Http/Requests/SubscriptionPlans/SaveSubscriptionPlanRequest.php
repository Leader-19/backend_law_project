<?php

namespace App\Http\Requests\SubscriptionPlans;

use Illuminate\Foundation\Http\FormRequest;

class SaveSubscriptionPlanRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'], 'currency' => ['required', 'string', 'in:USD,KHR,THB'],
            'duration_days' => ['nullable', 'integer', 'min:1'], 'features' => ['nullable', 'array'], 'features.*' => ['string'],
            'max_categories' => ['nullable', 'integer', 'min:1'], 'max_documents' => ['nullable', 'integer', 'min:1'],
            'max_text_contents' => ['nullable', 'integer', 'min:1'], 'max_storage_mb' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'], 'category_ids' => ['nullable', 'array'], 'category_ids.*' => ['integer', 'exists:categories,id'],
        ];
    }
}
