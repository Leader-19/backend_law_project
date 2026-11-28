<?php

namespace App\Http\Requests\Quizzes;

use Illuminate\Foundation\Http\FormRequest;

class ReorderQuizQuestionsRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['question_ids' => ['required', 'array'], 'question_ids.*' => ['exists:quiz_questions,id']]; }
}
