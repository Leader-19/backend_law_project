<?php

namespace App\Services\Users;

use App\Interfaces\Users\FrontendUsersInterface;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class FrontendUsersService
{
    public function __construct(private readonly FrontendUsersInterface $repository) {}
    public function paginate(int $perPage, string $search): LengthAwarePaginator { return $this->repository->paginate($perPage, $search); }
    public function find(int|string $id, array $relations = []): User { return $this->repository->findFrontend($id, $relations); }
    public function roleNames(): array { return $this->repository->roleNames(); }
    public function findPlan(int|string $id): SubscriptionPlan { return $this->repository->findPlan($id); }
    public function findCategory(int|string $id): Category { return $this->repository->findCategory($id); }
    public function categoriesFor(User $user, int $perPage): array { return ['assigned' => $this->repository->paginateCategories($user, $perPage), 'all' => $this->repository->categories()]; }
    public function update(User $user, array $data, bool $actorIsAdmin): void
    {
        $roles = array_key_exists('roles', $data) ? (array) $data['roles'] : null;
        if ($roles !== null) {
            $grantsAdmin = in_array('Admin', $roles, true) || in_array('Super Admin', $roles, true);
            abort_if($grantsAdmin && ! $actorIsAdmin, 403, 'Only administrators can grant the Admin role.');
            if ($grantsAdmin) { $roles = $this->repository->roleNames(); }
        }
        DB::transaction(fn () => $this->repository->update($user, $data, $roles));
    }
    public function delete(User $user): void { $this->repository->delete($user); }
    public function assignCategories(User $user, array $assignments): void
    {
        DB::transaction(function () use ($user, $assignments) {
            $this->repository->assignCategories($user, $assignments);
            ActivityLog::record('categories_assigned', 'Categories assigned to '.$user->name, $user, ['assignment_count' => count($assignments)]);
        });
    }
    public function removeCategory(User $user, Category $category): void { $this->repository->removeCategory($user, $category); }
    public function assignPlan(User $user, SubscriptionPlan $plan, array $data): bool
    {
        return DB::transaction(function () use ($user, $plan, $data) {
            $updated = $this->repository->assignPlan($user, $plan, $data);
            $this->repository->syncPlanCategories($user, $plan);
            return $updated;
        });
    }
    public function cancelPlan(User $user): void { $this->repository->cancelPlan($user); }
}
