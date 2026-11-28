<?php

namespace App\Http\Requests\Quizzes;

use Illuminate\Foundation\Http\FormRequest;

class SaveQuizQuestionRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['question' => ['required', 'string', 'max:1000'], 'type' => ['required', 'string', 'in:multiple_choice,true_false'], 'options' => ['required', 'array', 'min:2'], 'options.*.id' => ['sometimes', 'nullable', 'integer'], 'options.*.option_text' => ['required', 'string', 'max:255'], 'options.*.is_correct' => ['required', 'boolean']];
    }
}
