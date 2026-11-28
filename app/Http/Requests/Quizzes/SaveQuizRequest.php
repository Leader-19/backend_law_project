<?php

namespace App\Http\Requests\Quizzes;

use Illuminate\Foundation\Http\FormRequest;

class SaveQuizRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:1000'], 'category_id' => ['required', 'exists:categories,id'], 'passing_score' => ['required', 'integer', 'min:0', 'max:100'], 'time_limit_minutes' => ['nullable', 'integer', 'min:1'], 'max_attempts' => ['nullable', 'integer', 'min:0'], 'is_active' => ['boolean']];
    }
}
