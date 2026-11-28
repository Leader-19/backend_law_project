<?php

namespace App\Http\Controllers;

use App\Services\Quizzes\LeaderboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeaderboardController extends Controller
{
    public function index(Request $request, LeaderboardService $leaderboards): Response
    {
        $data = $leaderboards->forUser($request->user());

        return Inertia::render('Leaderboard/Index', [
            'leaderboard' => $data['leaderboard'],
            'userRank' => $data['user_rank'],
            'userStats' => $data['user_stats'],
        ]);
    }
}
