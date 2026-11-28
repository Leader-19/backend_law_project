<?php

namespace App\Interfaces\Auth;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

interface ApiAuthInterface
{
    public function emailExists(string $email): bool;
    public function findByEmail(string $email): ?User;
    public function createUser(array $data): User;
    public function deleteAvatar(string $path): void;
    public function deleteCurrentToken(User $user): void;
    public function updateProfile(User $user, array $data): User;
    public function updatePassword(User $user, string $password): void;
    public function storeAvatar(UploadedFile $file): string;
    public function setAvatar(User $user, string $path): void;
    public function activeSubscriptions(User $user): Collection;
    public function roleNames(User $user): Collection;
    public function permissions(User $user): Collection;
    public function createToken(User $user, string $deviceName): string;
    public function resetCredentials(User $user, string $password, string $rememberToken): void;
}
