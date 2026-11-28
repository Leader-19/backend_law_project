<?php

namespace App\Http\Controllers;

use App\Http\Requests\Quizzes\SubmitQuizRequest;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\Quizzes\QuizAttemptsService;
use App\Services\Quizzes\QuizBrowsingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    public function __construct(
        private readonly QuizAttemptsService $attempts,
        private readonly QuizBrowsingService $browsing,
    ) {}
    public function index(Request $request): Response
    {
        $quizzes = $this->browsing->quizzesForWeb($request->user());

        return Inertia::render('Quizzes/Index', [
            'quizzes' => $quizzes,
        ]);
    }

    public function show(Request $request, Quiz $quiz): Response
    {
        $user = $request->user();

        $this->browsing->loadCategory($quiz, true);
        abort_unless($this->browsing->canViewQuiz($quiz, $user), 403, 'You do not have access to this quiz.');

        $this->browsing->loadQuestions($quiz);

        $attempts = $this->browsing->attemptsForQuiz($quiz, $user);

        return Inertia::render('Quizzes/Show', [
            'quiz' => $quiz,
            'attempts' => $attempts,
            'canAttempt' => $this->browsing->canAttemptQuiz($quiz, $user),
        ]);
    }

    public function take(Request $request, Quiz $quiz): Response|RedirectResponse
    {
        $user = $request->user();

        $this->browsing->loadCategory($quiz, true);
        abort_unless($this->browsing->canViewQuiz($quiz, $user), 403, 'You do not have access to this quiz.');

        if (! $this->browsing->canAttemptQuiz($quiz, $user)) {
            return redirect()->route('quizzes.show', $quiz)
                ->with('error', 'You cannot attempt this quiz.');
        }

        $this->browsing->loadQuestions($quiz);

        return Inertia::render('Quizzes/Take', [
            'quiz' => $quiz,
        ]);
    }

    public function submit(SubmitQuizRequest $request, Quiz $quiz): RedirectResponse
    {
        $user = $request->user();

        $this->browsing->loadCategory($quiz, true);
        abort_unless($this->browsing->canViewQuiz($quiz, $user), 403, 'You do not have access to this quiz.');

        if (! $this->browsing->canAttemptQuiz($quiz, $user)) {
            return back()->with('error', 'You cannot attempt this quiz.');
        }

        try {
            $attempt = $this->attempts->submit($quiz, $user, $request->validated('answers'));

            return redirect()->route('quizzes.result', $attempt)
                ->with('success', $attempt->passed
                    ? 'Congratulations! You passed the quiz!'
                    : 'You did not pass this time. You can try again.'
                );
        } catch (\Exception $e) {
            return back()->with('error', 'An error occurred while submitting your answers.');
        }
    }

    public function result(Request $request, QuizAttempt $attempt): Response
    {
        abort_unless($this->attempts->belongsToUser($attempt, $request->user()), 403);

        $this->browsing->loadAttemptDetails($attempt, true);

        return Inertia::render('Quizzes/Result', [
            'attempt' => $attempt,
        ]);
    }

    public function myAttempts(Request $request): Response
    {
        $attempts = $this->browsing->attemptsForWeb($request->user());

        return Inertia::render('Quizzes/MyAttempts', [
            'attempts' => $attempts,
        ]);
    }
}
