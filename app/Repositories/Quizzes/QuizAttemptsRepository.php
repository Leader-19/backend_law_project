<?php

namespace App\Repositories\Quizzes;

use App\Interfaces\Quizzes\QuizAttemptsInterface;
use App\Models\Certificate;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\UserAnswer;

class QuizAttemptsRepository implements QuizAttemptsInterface
{
    public function submit(Quiz $quiz, User $user, array $answers): QuizAttempt
    {
        $answersByQuestion = [];
        foreach ($answers as $answer) { $answersByQuestion[$answer['question_id']][] = $answer['option_id']; }
        $attempt = QuizAttempt::create(['quiz_id' => $quiz->id, 'user_id' => $user->id, 'started_at' => now(), 'completed_at' => now()]);
        $questions = $quiz->questions()->with('options')->get();
        $totalQuestions = $questions->count();
        $correctCount = 0;
        $rows = [];
        foreach ($questions as $question) {
            $selected = $answersByQuestion[$question->id] ?? [];
            $correct = $question->options->where('is_correct', true)->pluck('id')->all();
            if ($correct !== [] && array_diff($correct, $selected) === [] && array_diff($selected, $correct) === []) { $correctCount++; }
            foreach ($selected as $optionId) {
                $option = $question->options->firstWhere('id', $optionId);
                $rows[] = ['attempt_id' => $attempt->id, 'question_id' => $question->id, 'option_id' => $optionId, 'is_correct' => $option?->is_correct ?? false, 'created_at' => now(), 'updated_at' => now()];
            }
        }
        if ($rows !== []) { UserAnswer::insert($rows); }
        $score = $totalQuestions > 0 ? (int) round(($correctCount / $totalQuestions) * 100) : 0;
        $passed = $score >= $quiz->passing_score;
        $attempt->update(['score' => $score, 'total_questions' => $totalQuestions, 'correct_answers' => $correctCount, 'passed' => $passed]);
        if ($passed) {
            Certificate::create(['user_id' => $user->id, 'quiz_id' => $quiz->id, 'attempt_id' => $attempt->id, 'certificate_number' => Certificate::generateCertificateNumber(), 'score' => $score]);
        }
        return $attempt->load(['quiz.category', 'answers.question', 'answers.option', 'certificate']);
    }
}
