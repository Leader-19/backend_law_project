<?php

namespace App\Repositories\Users;

use App\Interfaces\Users\FrontendUsersInterface;
use App\Models\Category;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

class FrontendUsersRepository implements FrontendUsersInterface
{
    public function paginate(int $perPage, string $search): LengthAwarePaginator
    {
        return User::where('registration_source', 'frontend')->when($search !== '', fn ($q) => $q->where(fn ($nested) => $nested->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))->with('roles')->orderByDesc('created_at')->paginate($perPage)->withQueryString();
    }
    public function findFrontend(int|string $id, array $relations = []): User
    {
        return User::where('registration_source', 'frontend')->with($relations)->findOrFail($id);
    }
    public function roleNames(): array { return Role::pluck('name')->all(); }
    public function findPlan(int|string $id): SubscriptionPlan { return SubscriptionPlan::findOrFail($id); }
    public function findCategory(int|string $id): Category { return Category::findOrFail($id); }
    public function paginateCategories(User $user, int $perPage): LengthAwarePaginator
    {
        return $user->categoryPermissions()->withPivot('permission')->orderBy('title')->paginate($perPage)->withQueryString()
            ->through(fn ($category) => ['id' => $category->id, 'title' => $category->title, 'description' => $category->description, 'permission' => $category->pivot->permission]);
    }
    public function categories(): Collection { return Category::orderBy('title')->get(['id', 'title', 'description']); }
    public function update(User $user, array $data, ?array $roles): void
    {
        $user->name = $data['name'];
        $user->email = $data['email'];
        if (! empty($data['password'])) { $user->password = $data['password']; }
        $user->save();
        if ($roles !== null) { $user->syncRoles($roles); }
    }
    public function delete(User $user): void { $user->delete(); }
    public function assignCategories(User $user, array $assignments): void
    {
        foreach ($assignments as $assignment) {
            Category::findOrFail($assignment['category_id'])->users()->syncWithoutDetaching([$user->id => ['permission' => implode(',', $assignment['permissions'])]]);
        }
    }
    public function removeCategory(User $user, Category $category): void { $category->users()->detach($user->id); }
    public function assignPlan(User $user, SubscriptionPlan $plan, array $data): bool
    {
        if (array_key_exists('subscription_id', $data)) {
            $subscription = UserSubscription::where('user_id', $user->id)->whereKey($data['subscription_id'])->firstOrFail();
            $subscription->update(['subscription_plan_id' => $plan->id, 'status' => $data['status'] ?? $subscription->status, 'starts_at' => $data['starts_at'] ?? $subscription->starts_at, 'ends_at' => $data['ends_at'] ?? ($plan->duration_days ? now()->addDays($plan->duration_days) : null)]);
            return true;
        }
        UserSubscription::create(['user_id' => $user->id, 'subscription_plan_id' => $plan->id, 'status' => $data['status'] ?? 'active', 'starts_at' => $data['starts_at'] ?? now(), 'ends_at' => $data['ends_at'] ?? ($plan->duration_days ? now()->addDays($plan->duration_days) : null)]);
        return false;
    }
    public function cancelPlan(User $user): void
    {
        $subscription = UserSubscription::where('user_id', $user->id)->where('status', 'active')->latest()->firstOrFail();
        $subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);
    }
    public function syncPlanCategories(User $user, SubscriptionPlan $plan): void
    {
        foreach ($plan->categories as $category) {
            if (! $category->users()->where('user_id', $user->id)->exists()) {
                $category->users()->attach($user->id, ['permission' => 'view']);
            }
        }
    }
}
