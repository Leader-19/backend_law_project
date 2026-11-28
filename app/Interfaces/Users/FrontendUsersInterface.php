<?php

namespace App\Interfaces\Users;

use App\Models\Category;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface FrontendUsersInterface
{
    public function paginate(int $perPage, string $search): LengthAwarePaginator;
    public function findFrontend(int|string $id, array $relations = []): User;
    public function roleNames(): array;
    public function findPlan(int|string $id): SubscriptionPlan;
    public function findCategory(int|string $id): Category;
    public function paginateCategories(User $user, int $perPage): LengthAwarePaginator;
    public function categories(): Collection;
    public function update(User $user, array $data, ?array $roles): void;
    public function delete(User $user): void;
    public function assignCategories(User $user, array $assignments): void;
    public function removeCategory(User $user, Category $category): void;
    public function assignPlan(User $user, SubscriptionPlan $plan, array $data): bool;
    public function syncPlanCategories(User $user, SubscriptionPlan $plan): void;
    public function cancelPlan(User $user): void;
}
