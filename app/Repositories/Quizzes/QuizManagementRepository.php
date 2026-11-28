<?php

namespace App\Repositories\Quizzes;

use App\Interfaces\Quizzes\QuizManagementInterface;
use App\Models\Category;
use App\Models\Quiz;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class QuizManagementRepository implements QuizManagementInterface
{
    public function loadCategory(Quiz $quiz): Quiz { return $quiz->load('category:id,title'); }
    public function loadForEdit(Quiz $quiz): Quiz { return $quiz->load(['questions.options', 'category:id,title']); }
    public function questionBelongsToQuiz(QuizQuestion $question, Quiz $quiz): bool { return (int) $question->quiz_id === (int) $quiz->id; }

    public function categories(): Collection { return Category::orderBy('title')->get(['id', 'title', 'parent_id']); }
    public function paginate(string $search): LengthAwarePaginator
    {
        return Quiz::with(['category:id,title', 'creator:id,name'])->withCount(['questions', 'attempts'])
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))->latest()->paginate(15)->withQueryString();
    }
    public function createQuiz(array $data, int $creatorId): Quiz { return Quiz::create($data + ['created_by' => $creatorId]); }
    public function updateQuiz(Quiz $quiz, array $data): Quiz { $quiz->update($data); return $quiz; }
    public function deleteQuiz(Quiz $quiz): void { $quiz->delete(); }
    public function createQuestion(Quiz $quiz, array $data): QuizQuestion
    {
        $question = $quiz->questions()->create(['question' => $data['question'], 'type' => $data['type'], 'sort_order' => ($quiz->questions()->max('sort_order') ?? 0) + 1]);
        $this->insertOptions($question, $data['options']);
        return $question->load('options');
    }
    public function updateQuestion(QuizQuestion $question, array $data): QuizQuestion
    {
        $question->update(['question' => $data['question'], 'type' => $data['type']]);
        $question->options()->delete();
        $this->insertOptions($question, $data['options']);
        return $question->load('options');
    }
    private function insertOptions(QuizQuestion $question, array $options): void
    {
        $rows = [];
        foreach ($options as $index => $option) {
            $rows[] = ['question_id' => $question->id, 'option_text' => $option['option_text'], 'is_correct' => $option['is_correct'], 'sort_order' => $index, 'created_at' => now(), 'updated_at' => now()];
        }
        QuizOption::insert($rows);
    }
    public function deleteQuestion(QuizQuestion $question): void { $question->delete(); }
    public function reorder(Quiz $quiz, array $questionIds): void
    {
        foreach ($questionIds as $index => $questionId) { $quiz->questions()->whereKey($questionId)->update(['sort_order' => $index]); }
    }
    public function attempts(Quiz $quiz): array
    {
        $quiz->load('category:id,title');
        $attempts = $quiz->attempts()->with('user:id,name,email')->latest('completed_at')->paginate(20);
        $row = $quiz->attempts()->selectRaw('COUNT(*) as total_attempts, ROUND(AVG(score), 1) as average_score, SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as passed_count')->first();
        $total = (int) ($row->total_attempts ?? 0);
        return ['quiz' => $quiz, 'attempts' => $attempts, 'stats' => ['total_attempts' => $total, 'average_score' => (float) ($row->average_score ?? 0), 'pass_rate' => $total ? round(($row->passed_count / $total) * 100, 1) : 0]];
    }
}
