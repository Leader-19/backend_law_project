<?php

namespace App\Http\Requests\Quizzes;

use Illuminate\Foundation\Http\FormRequest;

class SubmitQuizRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['answers' => ['required', 'array'], 'answers.*.question_id' => ['required', 'exists:quiz_questions,id'], 'answers.*.option_id' => ['required', 'exists:quiz_options,id']]; }
}
