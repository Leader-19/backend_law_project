<?php

namespace App\Interfaces\Users;

use App\Models\User;

interface EmailVerificationInterface
{
    public function findById(string $id): ?User;
    public function findByEmail(string $email): ?User;
}
