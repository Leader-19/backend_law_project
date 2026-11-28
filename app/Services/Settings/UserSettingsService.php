<?php

namespace App\Services\Settings;

use App\Interfaces\Settings\UserSettingsInterface;
use App\Models\User;

class UserSettingsService
{
    public function __construct(private readonly UserSettingsInterface $repository) {}
    public function updateProfile(User $user, array $data): User { return $this->repository->updateProfile($user, $data); }
    public function updatePassword(User $user, string $password): void { $this->repository->updatePassword($user, $password); }
    public function deleteAccount(User $user): void { $this->repository->deleteAccount($user); }
}
