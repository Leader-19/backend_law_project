<?php

namespace App\Repositories\Auth;

use App\Interfaces\Auth\ApiAuthInterface;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

class ApiAuthRepository implements ApiAuthInterface
{
    public function emailExists(string $email): bool { return User::where('email', $email)->exists(); }
    public function findByEmail(string $email): ?User { return User::where('email', $email)->first(); }
    public function createUser(array $data): User { return User::create($data); }
    public function deleteAvatar(string $path): void
    {
        if (Storage::disk('s3')->exists($path)) Storage::disk('s3')->delete($path);
    }
    public function deleteCurrentToken(User $user): void { $user->currentAccessToken()?->delete(); }
    public function updateProfile(User $user, array $data): User
    {
        $user->fill($data);
        if ($user->isDirty('email')) $user->email_verified_at = null;
        $user->save();
        return $user;
    }
    public function updatePassword(User $user, string $password): void { $user->update(['password' => $password]); }
    public function storeAvatar(UploadedFile $file): string { return $file->store('avatars', 's3'); }
    public function setAvatar(User $user, string $path): void { $user->update(['avatar' => $path]); }
    public function activeSubscriptions(User $user): Collection { return $user->activeSubscriptions()->with('plan')->get(); }
    public function roleNames(User $user): Collection { return $user->getRoleNames()->values(); }
    public function permissions(User $user): Collection { return $user->getAllPermissions()->pluck('name')->values(); }
    public function createToken(User $user, string $deviceName): string { return $user->createToken($deviceName)->plainTextToken; }
    public function resetCredentials(User $user, string $password, string $rememberToken): void
    {
        $user->forceFill(['password' => $password, 'remember_token' => $rememberToken])->save();
    }
}
