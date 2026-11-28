<?php

namespace App\Services\Users;

use App\Interfaces\Users\EmailVerificationInterface;
use Illuminate\Auth\Events\Verified;

class EmailVerificationService
{
    public function __construct(private readonly EmailVerificationInterface $repository) {}

    public function verify(string $id, string $hash): bool
    {
        $user = $this->repository->findById($id);
        if (! $user || ! hash_equals($hash, sha1($user->getEmailForVerification()))) return false;
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }
        return true;
    }

    public function resend(string $email): void
    {
        $user = $this->repository->findByEmail($email);
        if ($user && ! $user->hasVerifiedEmail()) $user->sendEmailVerificationNotification();
    }
}
