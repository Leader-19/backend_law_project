<?php

namespace App\Interfaces\Settings;

use App\Models\User;

interface UserSettingsInterface
{
    public function updateProfile(User $user, array $data): User;
    public function updatePassword(User $user, string $password): void;
    public function deleteAccount(User $user): void;
}
