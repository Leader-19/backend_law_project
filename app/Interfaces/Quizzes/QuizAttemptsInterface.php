<?php

namespace App\Interfaces\Quizzes;

use App\Models\Quiz;
use App\Models\User;
use App\Models\QuizAttempt;

interface QuizAttemptsInterface
{
    public function submit(Quiz $quiz, User $user, array $answers): QuizAttempt;
}
