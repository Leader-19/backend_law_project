<?php

namespace App\Repositories\Users;

use App\Interfaces\Users\UsersInterface;
use App\Models\Category;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UsersRepository implements UsersInterface
{
    public function paginate(int $perPage, string $search, ?int $excludeId = null): LengthAwarePaginator
    {
        return User::query()
            ->with(['roles', 'categoryPermissions'])
            ->when($excludeId !== null, fn ($query) => $query->where('id', '!=', $excludeId))
            ->when($search !== '', fn ($query) => $query->where(fn ($nested) => $nested
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function roles(): array
    {
        return Role::query()->pluck('name')->all();
    }

    public function find(int|string $id): User
    {
        return User::with('roles')->findOrFail($id);
    }

    public function create(array $data, array $roleNames): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'registration_source' => 'admin',
        ]);
        $user->syncRoles($roleNames);

        return $user;
    }

    public function update(User $user, array $data, array $roleNames): User
    {
        $user->name = $data['name'];
        $user->email = $data['email'];

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();
        $user->syncRoles($roleNames);

        return $user;
    }

    public function categories(): Collection
    {
        return Category::query()->orderBy('title')->get(['id', 'title']);
    }

    public function categoryAssignmentMatrix(int $excludeUserId): array
    {
        $users = User::query()
            ->where('id', '!=', $excludeUserId)
            ->with(['roles', 'categoryPermissions'])
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $userCategoryMap = [];
        foreach ($users as $user) {
            $userCategoryMap[$user->id] = $user->categoryPermissions
                ->mapWithKeys(fn ($category) => [$category->id => $category->pivot->permission])
                ->all();
        }

        return [
            'users' => $users->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name'),
            ]),
            'categories' => $this->categories(),
            'userCategoryMap' => $userCategoryMap,
        ];
    }

    public function syncCategoryAssignment(int $userId, int $categoryId, string $permission): void
    {
        Category::findOrFail($categoryId)->users()->syncWithoutDetaching([
            $userId => ['permission' => $permission],
        ]);
    }

    public function delete(User $user): void
    {
        $user->delete();
    }
}
