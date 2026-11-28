<?php

namespace App\Repositories\Settings;

use App\Interfaces\Settings\UserSettingsInterface;
use App\Models\User;

class UserSettingsRepository implements UserSettingsInterface
{
    public function updateProfile(User $user, array $data): User
    {
        $user->fill($data);
        if ($user->isDirty('email')) { $user->email_verified_at = null; }
        $user->save();
        return $user;
    }
    public function updatePassword(User $user, string $password): void { $user->update(['password' => $password]); }
    public function deleteAccount(User $user): void { $user->delete(); }
}
