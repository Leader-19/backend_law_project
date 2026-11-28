<?php

namespace App\Interfaces\Quizzes;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface QuizManagementInterface
{
    public function loadCategory(Quiz $quiz): Quiz;
    public function loadForEdit(Quiz $quiz): Quiz;
    public function questionBelongsToQuiz(QuizQuestion $question, Quiz $quiz): bool;
    public function categories(): Collection;
    public function paginate(string $search): LengthAwarePaginator;
    public function createQuiz(array $data, int $creatorId): Quiz;
    public function updateQuiz(Quiz $quiz, array $data): Quiz;
    public function deleteQuiz(Quiz $quiz): void;
    public function createQuestion(Quiz $quiz, array $data): QuizQuestion;
    public function updateQuestion(QuizQuestion $question, array $data): QuizQuestion;
    public function deleteQuestion(QuizQuestion $question): void;
    public function reorder(Quiz $quiz, array $questionIds): void;
    public function attempts(Quiz $quiz): array;
}
