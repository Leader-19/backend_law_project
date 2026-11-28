<?php

namespace App\Repositories\Users;

use App\Interfaces\Users\EmailVerificationInterface;
use App\Models\User;

class EmailVerificationRepository implements EmailVerificationInterface
{
    public function findById(string $id): ?User { return User::find($id); }
    public function findByEmail(string $email): ?User { return User::where('email', $email)->first(); }
}
