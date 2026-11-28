<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class AssignFrontendUserPlanRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'], 'subscription_id' => ['nullable', 'integer'], 'status' => ['nullable', 'string', 'in:active,cancelled,expired,pending'], 'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date']];
    }
}
