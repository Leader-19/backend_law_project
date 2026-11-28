<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Quizzes\SubmitQuizRequest;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\Quizzes\QuizBrowsingService;
use App\Services\Quizzes\QuizAttemptsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function __construct(
        private readonly QuizAttemptsService $attempts,
        private readonly QuizBrowsingService $browsing,
    ) {}
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $quizzes = $this->browsing->quizzesFor($user);

        return response()->json([
            'status' => 'success',
            'data' => $quizzes->items(),
            'pagination' => [
                'current_page' => $quizzes->currentPage(),
                'last_page' => $quizzes->lastPage(),
                'per_page' => $quizzes->perPage(),
                'total' => $quizzes->total(),
            ],
        ]);
    }

    public function show(Request $request, Quiz $quiz): JsonResponse
    {
        $user = $request->user();

        $this->browsing->loadCategory($quiz);
        abort_unless($this->browsing->canViewQuiz($quiz, $user), 403, 'You do not have access to this quiz.');

        $this->browsing->loadQuestions($quiz);

        $attempts = $this->browsing->attemptsForQuiz($quiz, $user);

        return response()->json([
            'status' => 'success',
            'quiz' => $quiz,
            'attempts' => $attempts,
            'can_attempt' => $this->browsing->canAttemptQuiz($quiz, $user),
        ]);
    }

    public function take(Request $request, Quiz $quiz): JsonResponse
    {
        $user = $request->user();

        $this->browsing->loadCategory($quiz);
        abort_unless($this->browsing->canViewQuiz($quiz, $user), 403, 'You do not have access to this quiz.');

        if (! $this->browsing->canAttemptQuiz($quiz, $user)) {
            return response()->json(['message' => 'You cannot attempt this quiz.'], 403);
        }

        $this->browsing->loadQuestions($quiz);

        return response()->json([
            'status' => 'success',
            'quiz' => $quiz,
        ]);
    }

    public function submit(SubmitQuizRequest $request, Quiz $quiz): JsonResponse
    {
        $user = $request->user();

        $this->browsing->loadCategory($quiz);
        abort_unless($this->browsing->canViewQuiz($quiz, $user), 403, 'You do not have access to this quiz.');

        if (! $this->browsing->canAttemptQuiz($quiz, $user)) {
            return response()->json(['message' => 'You cannot attempt this quiz.'], 403);
        }

        try {
            $attempt = $this->attempts->submit($quiz, $user, $request->validated('answers'));

            return response()->json([
                'status' => 'success',
                'attempt' => $attempt,
                'message' => $attempt->passed
                    ? 'Congratulations! You passed the quiz!'
                    : 'You did not pass this time. You can try again.',
            ]);

        } catch (\Exception $e) {
            return response()->json(['message' => 'An error occurred while submitting your answers.'], 500);
        }
    }

    public function result(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $user = $request->user();

        // Ensure user can only view their own attempts
        abort_unless($this->attempts->belongsToUser($attempt, $user), 403);

        $this->browsing->loadAttemptDetails($attempt);

        return response()->json([
            'status' => 'success',
            'attempt' => $attempt,
        ]);
    }

    public function myAttempts(Request $request): JsonResponse
    {
        $user = $request->user();

        $attempts = $this->browsing->attemptsFor($user);

        return response()->json([
            'status' => 'success',
            'data' => $attempts->items(),
            'pagination' => [
                'current_page' => $attempts->currentPage(),
                'last_page' => $attempts->lastPage(),
                'per_page' => $attempts->perPage(),
                'total' => $attempts->total(),
            ],
        ]);
    }
}
