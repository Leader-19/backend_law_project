<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

class DashboardIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $this->merge(['activity_limit' => min(max((int) $this->input('activity_limit', 5), 1), 20)]);
    }

    public function rules(): array
    {
        return ['activity_search' => ['nullable', 'string', 'max:255'], 'activity_limit' => ['required', 'integer', 'min:1', 'max:20']];
    }
}
