<?php

namespace App\Services\Quizzes;

use App\Interfaces\Quizzes\QuizBrowsingInterface;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class QuizBrowsingService
{
    public function __construct(private readonly QuizBrowsingInterface $repository) {}

    public function loadCategory(Quiz $quiz, bool $forWeb = false): Quiz
    {
        return $this->repository->loadCategory($quiz, $forWeb);
    }

    public function loadQuestions(Quiz $quiz): Quiz
    {
        return $this->repository->loadQuestions($quiz);
    }

    public function loadAttemptDetails(QuizAttempt $attempt, bool $forWeb = false): QuizAttempt
    {
        return $this->repository->loadAttemptDetails($attempt, $forWeb);
    }

    public function canViewQuiz(Quiz $quiz, User $user): bool
    {
        if (! $quiz->relationLoaded('category')) {
            $this->repository->loadCategory($quiz, false);
        }

        return $user->hasRole('Admin') || $user->hasCategoryPermission('view', $quiz->category);
    }

    public function canAttemptQuiz(Quiz $quiz, User $user): bool
    {
        return $quiz->canUserAttempt($user);
    }

    public function quizzesFor(User $user): LengthAwarePaginator
    {
        $quizzes = $this->repository->paginateVisible($user);
        $quizzes->getCollection()->transform(function (Quiz $quiz) use ($user) {
            $attempts = $quiz->attemptsForUser($user);
            $quiz->user_attempts = $attempts->count();
            $quiz->user_best_score = $attempts->max('score');
            $quiz->user_passed = $attempts->where('passed', true)->isNotEmpty();
            $quiz->can_attempt = $this->canAttemptQuiz($quiz, $user);
            return $quiz;
        });

        return $quizzes;
    }

    public function quizzesForWeb(User $user): LengthAwarePaginator
    {
        $quizzes = $this->repository->paginateForWeb($user);
        $statsByQuiz = $this->repository->attemptStats($user, $quizzes->getCollection()->pluck('id')->all());
        $quizzes->getCollection()->transform(function (Quiz $quiz) use ($user, $statsByQuiz) {
            $stats = $statsByQuiz->get($quiz->id);
            $quiz->user_attempts = (int) ($stats->attempts_count ?? 0);
            $quiz->user_best_score = $stats->best_score ?? null;
            $quiz->user_passed = (bool) ($stats->has_passed ?? false);
            $quiz->can_attempt = $this->canAttemptQuiz($quiz, $user);
            return $quiz;
        });
        return $quizzes;
    }

    public function attemptsForQuiz(Quiz $quiz, User $user): Collection
    {
        return $this->repository->attemptsForQuiz($quiz, $user);
    }

    public function attemptsFor(User $user): LengthAwarePaginator
    {
        return $this->repository->paginateUserAttempts($user);
    }

    public function attemptsForWeb(User $user): LengthAwarePaginator
    {
        return $this->repository->paginateWebAttempts($user);
    }
}
