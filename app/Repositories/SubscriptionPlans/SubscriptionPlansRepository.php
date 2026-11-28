<?php

namespace App\Repositories\SubscriptionPlans;

use App\Interfaces\SubscriptionPlans\SubscriptionPlansInterface;
use App\Models\Category;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SubscriptionPlansRepository implements SubscriptionPlansInterface
{
    public function plans(): Collection { return SubscriptionPlan::with('categories:id,title')->orderBy('price')->get(); }
    public function categories(): Collection { return Category::orderBy('title')->get(['id', 'title', 'parent_id']); }

    public function subscriptions(?string $status): LengthAwarePaginator
    {
        return UserSubscription::with(['user', 'plan', 'payments:id,user_subscription_id,receipt_path,status'])
            ->when($status && in_array($status, ['active', 'pending', 'cancelled', 'expired']), fn ($q) => $q->where('status', $status))
            ->latest()->paginate(15)->withQueryString();
    }

    public function activeStats(): array
    {
        $counts = UserSubscription::where('status', 'active')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->selectRaw('user_id, count(*) as plan_count')->groupBy('user_id')->pluck('plan_count', 'user_id');

        return ['total_active' => $counts->sum(), 'multi_plan_users' => $counts->filter(fn ($count) => $count > 1)->count(), 'active_counts_by_user' => $counts->toArray()];
    }

    public function create(array $data, array $categoryIds): SubscriptionPlan
    {
        $base = Str::slug($data['name']);
        $slug = $base;
        for ($suffix = 1; SubscriptionPlan::where('slug', $slug)->exists(); $suffix++) { $slug = $base.'-'.$suffix; }
        $plan = SubscriptionPlan::create($data + ['slug' => $slug]);
        if ($categoryIds !== []) { $this->syncCategories($plan, $categoryIds); }
        return $plan;
    }

    public function update(SubscriptionPlan $plan, array $data, ?array $categoryIds): SubscriptionPlan
    {
        $plan->update($data);
        if ($categoryIds !== null) { $this->syncCategories($plan, $categoryIds); }
        return $plan;
    }

    public function delete(SubscriptionPlan $plan): void { $plan->delete(); }

    public function categoriesForPlan(SubscriptionPlan $plan, int $perPage, string $search): array
    {
        $categories = Category::orderBy('title')->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))->paginate($perPage)->withQueryString();
        return ['plan' => $plan->load('categories:id,title,parent_id'), 'categories' => $categories, 'all_category_ids' => Category::pluck('id')->all()];
    }

    public function syncCategories(SubscriptionPlan $plan, array $categoryIds): void
    {
        $plan->categories()->sync(collect($categoryIds)->mapWithKeys(fn ($id) => [$id => ['permission' => 'view']])->all());
    }
}
