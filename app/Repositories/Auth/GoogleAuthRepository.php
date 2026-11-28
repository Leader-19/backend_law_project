<?php

namespace App\Repositories\Auth;

use App\Interfaces\Auth\GoogleAuthInterface;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class GoogleAuthRepository implements GoogleAuthInterface
{
    public function findOrCreate(string $email, array $attributes): User
    {
        return User::firstOrCreate(['email' => $email], $attributes);
    }

    public function save(User $user): void { $user->save(); }

    public function assignNormalRole(User $user): void
    {
        if (Role::where('name', 'Normal')->exists() && ! $user->hasRole('Normal')) $user->assignRole('Normal');
    }

    public function storeAvatar(string $path, string $contents): void
    {
        Storage::disk('s3')->put($path, $contents);
    }
}
