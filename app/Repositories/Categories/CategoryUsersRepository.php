<?php

namespace App\Repositories\Categories;

use App\Interfaces\Categories\CategoryUsersInterface;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;

class CategoryUsersRepository implements CategoryUsersInterface
{
    public function indexData(Category $category, int $perPage, string $search, int $excludeUserId): array
    {
        $users = $category->users()->withPivot('permission')->orderBy('name')->paginate($perPage, ['users.id', 'users.name', 'users.email'], 'assigned_page')->through(fn ($user) => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'permission' => $user->pivot->permission]);
        $allUsers = User::where('id', '!=', $excludeUserId)->when($search !== '', fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))->orderBy('name')->paginate($perPage, ['id', 'name', 'email'], 'user_page')->withQueryString();
        $teams = $category->teams()->orderBy('name')->get(['roles.id', 'roles.name'])->map(fn ($role) => ['id' => $role->id, 'name' => $role->name, 'permission' => $role->pivot->permission]);
        $availableTeams = Cache::remember('roles.list', now()->addHour(), fn () => Role::orderBy('name')->get(['id', 'name']));
        return ['users' => $users, 'allUsers' => $allUsers, 'teams' => $teams, 'availableTeams' => $availableTeams];
    }
    public function assign(Category $category, int $userId, string $permission): void { $category->users()->syncWithoutDetaching([$userId => ['permission' => $permission]]); }
    public function update(Category $category, int $userId, string $permission): void { $category->users()->updateExistingPivot($userId, ['permission' => $permission]); }
    public function remove(Category $category, int $userId): void { $category->users()->detach($userId); }
    public function assignTeam(Category $category, int $roleId, string $permission): void { $category->teams()->syncWithoutDetaching([$roleId => ['permission' => $permission]]); }
    public function updateTeam(Category $category, int $roleId, string $permission): void { $category->teams()->updateExistingPivot($roleId, ['permission' => $permission]); }
    public function removeTeam(Category $category, int $roleId): void { $category->teams()->detach($roleId); }
}
