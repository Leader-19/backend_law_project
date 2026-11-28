<?php

namespace App\Http\Controllers;

use App\Http\Requests\Quizzes\QuizIndexRequest;
use App\Http\Requests\Quizzes\ReorderQuizQuestionsRequest;
use App\Http\Requests\Quizzes\SaveQuizQuestionRequest;
use App\Http\Requests\Quizzes\SaveQuizRequest;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Services\Quizzes\QuizManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuizManagementController extends Controller
{
    public function __construct(private readonly QuizManagementService $quizzes) {}

    public function index(QuizIndexRequest $request): Response
    {
        $search = trim((string) $request->validated('search', ''));
        $quizzes = $this->quizzes->paginate($search);

        return Inertia::render('Quizzes/Admin/Index', [
            'quizzes' => $quizzes,
            'search' => $search,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Quizzes/Admin/Create', [
            'categories' => $this->quizzes->categories(),
        ]);
    }

    public function store(SaveQuizRequest $request): RedirectResponse|JsonResponse
    {
        $quiz = $this->quizzes->createQuiz($request->validated(), (int) $request->user()->id);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Quiz created successfully.',
                'quiz' => $this->quizzes->loadCategory($quiz),
            ], 201);
        }

        return redirect()->route('quizzes-management.index')
            ->with('success', 'Quiz created successfully.')
            ->with('quiz_id', $quiz->id);
    }

    public function edit(Quiz $quiz): Response
    {
        $quiz = $this->quizzes->loadForEdit($quiz);

        return Inertia::render('Quizzes/Admin/Edit', [
            'quiz' => $quiz,
            'categories' => $this->quizzes->categories(),
        ]);
    }

    public function update(SaveQuizRequest $request, Quiz $quiz): RedirectResponse
    {
        $this->quizzes->updateQuiz($quiz, $request->validated());

        return back()->with('success', 'Quiz updated successfully.');
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        $this->quizzes->deleteQuiz($quiz);

        return redirect()->route('quizzes-management.index')
            ->with('success', 'Quiz deleted successfully.');
    }

    public function storeQuestion(SaveQuizQuestionRequest $request, Quiz $quiz): RedirectResponse|JsonResponse
    {
        try {
            $question = $this->quizzes->createQuestion($quiz, $request->validated());

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Question added successfully.',
                    'question' => $question,
                ], 201);
            }

            return back()->with('success', 'Question added successfully.');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to add question.',
                ], 422);
            }

            return back()->with('error', 'Failed to add question.');
        }
    }

    public function updateQuestion(SaveQuizQuestionRequest $request, Quiz $quiz, QuizQuestion $question): RedirectResponse|JsonResponse
    {
        abort_unless($this->quizzes->questionBelongsToQuiz($question, $quiz), 404);

        try {
            $question = $this->quizzes->updateQuestion($question, $request->validated());

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Question updated successfully.',
                    'question' => $question,
                ]);
            }

            return back()->with('success', 'Question updated successfully.');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to update question.',
                ], 422);
            }

            return back()->with('error', 'Failed to update question.');
        }
    }

    public function destroyQuestion(Quiz $quiz, QuizQuestion $question): RedirectResponse
    {
        abort_unless($this->quizzes->questionBelongsToQuiz($question, $quiz), 404);

        $this->quizzes->deleteQuestion($question);

        return back()->with('success', 'Question deleted successfully.');
    }

    public function reorderQuestions(ReorderQuizQuestionsRequest $request, Quiz $quiz): JsonResponse
    {
        $this->quizzes->reorder($quiz, $request->validated('question_ids'));

        return response()->json(['message' => 'Questions reordered successfully.']);
    }

    public function attempts(Quiz $quiz): Response
    {
        $data = $this->quizzes->attempts($quiz);

        return Inertia::render('Quizzes/Admin/Attempts', [
            ...$data,
        ]);
    }
}
