<?php

namespace App\Services\Quizzes;

use App\Interfaces\Quizzes\LeaderboardInterface;
use App\Models\User;

class LeaderboardService
{
    public function __construct(private readonly LeaderboardInterface $repository) {}

    public function forUser(User $user): array
    {
        $leaderboard = $this->repository->topUsers();
        $entry = $leaderboard->firstWhere('user_id', $user->id);
        return [
            'leaderboard' => $leaderboard,
            'user_rank' => $entry?->rank,
            'user_stats' => $entry ?? (object) ['total_attempts' => 0, 'best_score' => 0, 'quizzes_passed' => 0, 'average_score' => 0],
        ];
    }
}
