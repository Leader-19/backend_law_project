<?php

namespace App\Repositories\AdministratorBooks;

use App\Interfaces\AdministratorBooks\AdministratorBooksInterface;
use App\Models\AdministratorBook;
use App\Models\AdministratorBookCategory;
use App\Models\SubscriptionPlan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class AdministratorBooksRepository implements AdministratorBooksInterface
{
    public function paginate(string $search, int|string|null $categoryId): LengthAwarePaginator
    {
        return AdministratorBook::with(['category', 'subscriptionPlans'])->when($search !== '', fn ($q) => $q->where(fn ($nested) => $nested->where('title', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")))->when($categoryId, fn ($q) => $q->where('administrator_book_category_id', $categoryId))->orderByDesc('created_at')->paginate(10)->withQueryString();
    }
    public function categories(): Collection { return AdministratorBookCategory::orderBy('name')->get(); }
    public function plans(): Collection { return SubscriptionPlan::where('is_active', true)->orderBy('name')->get(['id', 'name', 'price', 'currency', 'is_active']); }
    public function create(array $data, ?string $filePath): AdministratorBook
    {
        $planIds = $data['plan_ids'] ?? [];
        unset($data['plan_ids']);
        $book = AdministratorBook::create($data + ['file_path' => $filePath]);
        $book->subscriptionPlans()->sync($planIds);
        return $book;
    }
    public function update(AdministratorBook $book, array $data, ?string $filePath): AdministratorBook
    {
        $planIds = $data['plan_ids'] ?? [];
        unset($data['plan_ids']);
        $book->update($data + ['file_path' => $filePath ?? $book->file_path]);
        $book->subscriptionPlans()->sync($planIds);
        return $book;
    }
    public function delete(AdministratorBook $book): void { $book->delete(); }
}
