<?php

namespace App\Interfaces\Auth;

use App\Models\User;

interface GoogleAuthInterface
{
    public function findOrCreate(string $email, array $attributes): User;
    public function save(User $user): void;
    public function assignNormalRole(User $user): void;
    public function storeAvatar(string $path, string $contents): void;
}
