<?php

namespace App\Services\Users;

use App\Interfaces\Users\UsersInterface;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class UsersService
{
    public function __construct(private readonly UsersInterface $repository) {}

    public function paginate(int $perPage, string $search, ?int $excludeId = null): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage, $search, $excludeId);
    }

    public function roleNames(): array
    {
        return $this->repository->roles();
    }

    public function find(int|string $id): User
    {
        return $this->repository->find($id);
    }

    public function create(array $data, array $roles, bool $actorIsAdmin): User
    {
        $roles = $this->normalizeAdminRoles($roles, $actorIsAdmin);

        return DB::transaction(fn () => $this->repository->create($data, $roles));
    }

    public function update(User $user, array $data, array $roles, bool $actorIsAdmin): User
    {
        $roles = $this->normalizeAdminRoles($roles, $actorIsAdmin);

        return DB::transaction(fn () => $this->repository->update($user, $data, $roles));
    }

    public function categoryUsers(int $perPage, string $search, int $excludeId): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage, $search, $excludeId)
            ->through(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->roles->pluck('name'),
                    'categories' => $user->categoryPermissions
                        ->map(fn ($category) => [
                            'id' => $category->id,
                            'title' => $category->title,
                            'permission' => $category->pivot->permission,
                        ]),
                ];
            });
    }

    public function categoryAssignmentMatrix(int $excludeId): array
    {
        return $this->repository->categoryAssignmentMatrix($excludeId);
    }

    public function assignCategories(array $assignments): void
    {
        DB::transaction(function () use ($assignments) {
            foreach ($assignments as $assignment) {
                $this->repository->syncCategoryAssignment(
                    (int) $assignment['user_id'],
                    (int) $assignment['category_id'],
                    implode(',', $assignment['permissions']),
                );
            }

            ActivityLog::record('category_assignments_updated', 'User category assignments updated', null, [
                'assignment_count' => count($assignments),
            ]);
        });
    }

    public function delete(User $user): void
    {
        $this->repository->delete($user);
    }

    private function normalizeAdminRoles(array $roles, bool $actorIsAdmin): array
    {
        $grantsAdmin = in_array('Admin', $roles, true) || in_array('Super Admin', $roles, true);
        abort_if($grantsAdmin && ! $actorIsAdmin, 403, 'Only administrators can grant the Admin role.');

        return $grantsAdmin ? $this->repository->roles() : $roles;
    }
}
