<?php

namespace App\Interfaces\Quizzes;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface QuizBrowsingInterface
{
    public function loadCategory(Quiz $quiz, bool $forWeb): Quiz;
    public function loadQuestions(Quiz $quiz): Quiz;
    public function loadAttemptDetails(QuizAttempt $attempt, bool $forWeb): QuizAttempt;
    public function paginateVisible(User $user): LengthAwarePaginator;
    public function paginateForWeb(User $user): LengthAwarePaginator;
    public function attemptStats(User $user, array $quizIds): Collection;
    public function attemptsForQuiz(Quiz $quiz, User $user): Collection;
    public function paginateUserAttempts(User $user): LengthAwarePaginator;
    public function paginateWebAttempts(User $user): LengthAwarePaginator;
}
