<?php

namespace App\Http\Requests\SubscriptionPlans;

use Illuminate\Foundation\Http\FormRequest;

class SyncSubscriptionPlanCategoriesRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['category_ids' => ['present', 'array'], 'category_ids.*' => ['integer', 'distinct', 'exists:categories,id']]; }
}
