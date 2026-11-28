<?php

namespace App\Services\Quizzes;

use App\Interfaces\Quizzes\QuizAttemptsInterface;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class QuizAttemptsService
{
    public function __construct(private readonly QuizAttemptsInterface $repository) {}
    public function belongsToUser(QuizAttempt $attempt, User $user): bool
    {
        return (int) $attempt->user_id === (int) $user->id;
    }

    public function submit(Quiz $quiz, User $user, array $answers): QuizAttempt
    {
        return DB::transaction(fn () => $this->repository->submit($quiz, $user, $answers));
    }
}
