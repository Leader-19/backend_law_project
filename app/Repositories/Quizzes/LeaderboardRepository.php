<?php

namespace App\Repositories\Quizzes;

use App\Interfaces\Quizzes\LeaderboardInterface;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LeaderboardRepository implements LeaderboardInterface
{
    public function topUsers(): Collection
    {
        return QuizAttempt::query()
            ->select('user_id', DB::raw('COUNT(*) as total_attempts'), DB::raw('MAX(score) as best_score'),
                DB::raw('SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as quizzes_passed'), DB::raw('ROUND(AVG(score), 1) as average_score'))
            ->whereHas('quiz', fn ($query) => $query->where('is_active', true))
            ->groupBy('user_id')->orderByDesc('best_score')->orderByDesc('average_score')->limit(50)->get()
            ->map(function ($entry, $index) {
                $entry->rank = $index + 1;
                $entry->user = User::select('id', 'name', 'avatar')->find($entry->user_id)?->append('avatar_url');
                return $entry;
            })
            ->filter(fn ($entry) => $entry->user !== null)->values();
    }
}
