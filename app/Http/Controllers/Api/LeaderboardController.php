<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Quizzes\LeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function index(Request $request, LeaderboardService $leaderboards): JsonResponse
    {
        $data = $leaderboards->forUser($request->user());

        return response()->json([
            'status' => 'success',
            'leaderboard' => $data['leaderboard'],
            'user_rank' => $data['user_rank'],
            'user_stats' => $data['user_stats'],
        ]);
    }
}
