<?php

namespace App\Services\Quizzes;

use App\Interfaces\Quizzes\QuizManagementInterface;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Support\Facades\DB;

class QuizManagementService
{
    public function __construct(private readonly QuizManagementInterface $repository) {}
    public function loadCategory(Quiz $quiz): Quiz { return $this->repository->loadCategory($quiz); }
    public function loadForEdit(Quiz $quiz): Quiz { return $this->repository->loadForEdit($quiz); }
    public function questionBelongsToQuiz(QuizQuestion $question, Quiz $quiz): bool { return $this->repository->questionBelongsToQuiz($question, $quiz); }
    public function categories() { return $this->repository->categories(); }
    public function paginate(string $search) { return $this->repository->paginate($search); }
    public function createQuiz(array $data, int $userId): Quiz { return $this->repository->createQuiz($this->normalizeQuiz($data), $userId); }
    public function updateQuiz(Quiz $quiz, array $data): Quiz { return $this->repository->updateQuiz($quiz, $this->normalizeQuiz($data)); }
    private function normalizeQuiz(array $data): array { $data['time_limit_minutes'] = $data['time_limit_minutes'] ?? null; $data['max_attempts'] = $data['max_attempts'] ?? 0; $data['is_active'] = $data['is_active'] ?? true; return $data; }
    public function deleteQuiz(Quiz $quiz): void { $this->repository->deleteQuiz($quiz); }
    public function createQuestion(Quiz $quiz, array $data): QuizQuestion { return DB::transaction(fn () => $this->repository->createQuestion($quiz, $data)); }
    public function updateQuestion(QuizQuestion $question, array $data): QuizQuestion { return DB::transaction(fn () => $this->repository->updateQuestion($question, $data)); }
    public function deleteQuestion(QuizQuestion $question): void { $this->repository->deleteQuestion($question); }
    public function reorder(Quiz $quiz, array $ids): void { DB::transaction(fn () => $this->repository->reorder($quiz, $ids)); }
    public function attempts(Quiz $quiz): array { return $this->repository->attempts($quiz); }
}
