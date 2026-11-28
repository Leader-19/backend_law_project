<?php

namespace App\Repositories\Dashboard;

use App\Interfaces\Dashboard\DashboardInterface;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\ContactMessage;
use App\Models\Document;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\TextContent;
use App\Models\User;
use App\Models\UserSubscription;

class DashboardRepository implements DashboardInterface
{
    public function apiData(?User $user): array
    {
        $admin = $user?->hasRole('Admin') ?? false;
        $viewableIds = $user && ! $admin ? $user->getViewableCategoryIds() : null;
        $totalCategories = $admin || ! $user ? Category::count() : Category::whereIn('id', $viewableIds)->count();
        $totalDocuments = $admin || ! $user ? Document::count() : Document::whereIn('category_id', $viewableIds)->count();
        $categories = Category::withCount('documents')->when(! $admin && $user, fn ($query) => $query->whereIn('id', $viewableIds))
            ->orderByDesc('documents_count')->get()->map(fn ($category) => [
                'name' => $category->title, 'count' => $category->documents_count, 'id' => $category->id,
            ]);
        $recentDocuments = Document::with('category')->when(! $admin && $user, fn ($query) => $query->whereIn('category_id', $viewableIds))
            ->latest()->limit(5)->get()->map(fn ($document) => [
                'id' => $document->id, 'name' => $document->doc_name,
                'category' => $document->category?->title ?? 'Unknown',
                'created_at' => $document->created_at->diffForHumans(),
            ]);

        return [
            'metrics' => ['total_users' => $admin ? User::count() : null, 'total_categories' => $totalCategories, 'total_documents' => $totalDocuments],
            'top_categories' => $categories->take(5),
            'all_categories' => $categories,
            'recent_documents' => $recentDocuments,
        ];
    }

    public function data(User $user, bool $admin, string $activitySearch, int $activityLimit): array
    {
        $viewableIds = $admin ? null : $user->getViewableCategoryIds();
        $viewableQuizIds = $admin ? null : Quiz::whereIn('category_id', $viewableIds)->pluck('id');
        $stats = $admin ? [
            'total_categories' => Category::count(), 'total_users' => User::count(), 'total_documents' => Document::count(), 'total_text_contents' => TextContent::count(), 'total_activities' => ActivityLog::count(), 'pending_approvals' => User::where('status', 'pending')->count(), 'total_quizzes' => Quiz::count(), 'total_quiz_attempts' => QuizAttempt::count(), 'total_certificates' => Certificate::count(), 'open_messages' => ContactMessage::where('status', 'open')->count(),
        ] : [
            'total_categories' => Category::whereIn('id', $viewableIds)->count(), 'total_users' => User::count(), 'total_documents' => Document::whereIn('category_id', $viewableIds)->count(), 'total_text_contents' => TextContent::whereIn('category_id', $viewableIds)->count(), 'total_activities' => ActivityLog::whereHas('subject', fn ($q) => $q->whereIn('id', $viewableIds))->count(), 'pending_approvals' => User::where('status', 'pending')->count(), 'total_quizzes' => Quiz::whereIn('category_id', $viewableIds)->count(), 'total_quiz_attempts' => QuizAttempt::whereIn('quiz_id', $viewableQuizIds)->count(), 'total_certificates' => Certificate::whereIn('quiz_id', $viewableQuizIds)->count(), 'open_messages' => ContactMessage::where('status', 'open')->count(),
        ];
        $activityQuery = ActivityLog::with('causer')->when(! $admin, fn ($q) => $q->whereHas('subject', fn ($subject) => $subject->whereIn('id', $viewableIds)));
        if ($activitySearch !== '') {
            $activityQuery->where(fn ($q) => $q->where('description', 'like', "%{$activitySearch}%")->orWhere('action', 'like', "%{$activitySearch}%")->orWhereHas('causer', fn ($causer) => $causer->where('name', 'like', "%{$activitySearch}%")));
        }
        $recentActivity = $activityQuery->latest()->limit($activityLimit)->get()->map(fn ($log) => ['id' => $log->id, 'action' => $log->action, 'severity' => $log->severity, 'description' => $log->description, 'causer_name' => $log->causer?->name ?? 'Automated task', 'created_at' => $log->created_at?->diffForHumans()])->all();
        $recentDocuments = Document::when(! $admin, fn ($q) => $q->whereIn('category_id', $viewableIds))->with('category', 'user')->latest()->limit(5)->get()
            ->map(fn ($doc) => ['id' => $doc->id, 'doc_name' => $doc->doc_name, 'category_title' => $doc->category?->title, 'user_name' => $doc->user?->name, 'created_at' => $doc->created_at?->diffForHumans()])->all();
        $categories = Category::when(! $admin, fn ($q) => $q->whereIn('id', $viewableIds))->withCount('documents')->when($admin, fn ($q) => $q->orderBy('title'))->get();
        $permissions = $admin ? collect() : $user->categoryPermissions->keyBy('id');
        $categories = $categories->map(function ($category) use ($admin, $permissions) {
            $item = ['id' => $category->id, 'title' => $category->title, 'description' => $category->description, 'documents_count' => $category->documents_count ?? 0];
            if ($admin) { $item['parent_id'] = $category->parent_id; }
            else { $item['permission'] = $permissions->get($category->id)?->pivot->permission ?? 'view'; }
            return $item;
        })->all();
        return compact('stats', 'recentActivity', 'recentDocuments', 'categories');
    }

    public function activeSubscription(User $user): mixed
    {
        return UserSubscription::where('user_id', $user->id)->where('status', 'active')->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->with('plan')->latest()->first();
    }
}
