<?php

namespace App\Repositories\Quizzes;

use App\Interfaces\Quizzes\QuizBrowsingInterface;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QuizBrowsingRepository implements QuizBrowsingInterface
{
    public function loadCategory(Quiz $quiz, bool $forWeb): Quiz
    {
        return $quiz->load($forWeb ? 'category:id,title' : 'category');
    }

    public function loadQuestions(Quiz $quiz): Quiz
    {
        return $quiz->load(['questions.options:id,question_id,option_text,sort_order']);
    }

    public function loadAttemptDetails(QuizAttempt $attempt, bool $forWeb): QuizAttempt
    {
        return $attempt->load($forWeb
            ? ['quiz.category:id,title', 'answers.question', 'answers.option', 'certificate']
            : ['quiz.category', 'answers.question', 'answers.option', 'certificate']);
    }

    public function paginateVisible(User $user): LengthAwarePaginator
    {
        return Quiz::query()
            ->whereIn('category_id', $user->getViewableCategoryIds())
            ->where('is_active', true)
            ->with('category')
            ->withCount('attempts')
            ->latest()
            ->paginate(12);
    }

    public function paginateForWeb(User $user): LengthAwarePaginator
    {
        return Quiz::query()->whereIn('category_id', $user->getViewableCategoryIds())->where('is_active', true)
            ->with('category:id,title')->withCount('attempts')->latest()->paginate(12);
    }

    public function attemptStats(User $user, array $quizIds): Collection
    {
        return DB::table('quiz_attempts')->where('user_id', $user->id)->whereIn('quiz_id', $quizIds)
            ->selectRaw('quiz_id, COUNT(*) as attempts_count, MAX(score) as best_score, MAX(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as has_passed')
            ->groupBy('quiz_id')->get()->keyBy('quiz_id');
    }

    public function attemptsForQuiz(Quiz $quiz, User $user): Collection
    {
        return $quiz->attemptsForUser($user)->latest('completed_at')->get();
    }

    public function paginateUserAttempts(User $user): LengthAwarePaginator
    {
        return $user->quizAttempts()->with('quiz.category')->latest('completed_at')->paginate(12);
    }

    public function paginateWebAttempts(User $user): LengthAwarePaginator
    {
        return $user->quizAttempts()->with(['quiz:id,title,category_id', 'quiz.category:id,title'])
            ->latest('completed_at')->paginate(12);
    }
}
