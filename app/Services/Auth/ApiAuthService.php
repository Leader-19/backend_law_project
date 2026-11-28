<?php

namespace App\Services\Auth;

use App\Interfaces\Auth\ApiAuthInterface;
use App\Models\User;
use App\Notifications\RegistrationCode;
use App\Services\SubscriptionService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;

class ApiAuthService
{
    private const REGISTRATION_CODE_TTL_MINUTES = 3;

    public function __construct(
        private readonly ApiAuthInterface $repository,
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function emailExists(string $email): bool { return $this->repository->emailExists($email); }
    public function findByEmail(string $email): ?User { return $this->repository->findByEmail($email); }

    public function authenticate(string $email, string $password): array
    {
        $user = $this->repository->findByEmail($email);

        if (! $user || ! Hash::check($password, $user->password)) {
            return ['status' => 422, 'message' => 'The provided credentials are incorrect.'];
        }

        if (! $user->canLogin()) {
            $message = match ($user->status) {
                User::STATUS_PENDING => 'Your account is pending approval. Please wait for an administrator to approve your account.',
                User::STATUS_REJECTED => 'Your account has been rejected. Please contact an administrator for more information.',
                User::STATUS_INACTIVE => 'Your account has been deactivated. Please contact an administrator.',
                default => 'Your account cannot be accessed at this time.',
            };

            return ['status' => 403, 'message' => $message];
        }

        if (! $user->hasVerifiedEmail()) {
            return [
                'status' => 403,
                'message' => 'Please verify your email address before signing in. Check your inbox for the verification link.',
                'requires_verification' => true,
            ];
        }

        return ['user' => $user];
    }

    public function startRegistration(array $data): array
    {
        $code = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(self::REGISTRATION_CODE_TTL_MINUTES);
        $token = Crypt::encryptString(json_encode([
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => Hash::make($data['password']),
            'code' => $code,
            'expires_at' => $expiresAt->toIso8601String(),
        ]));
        Notification::route('mail', $data['email'])->notify(new RegistrationCode($code, self::REGISTRATION_CODE_TTL_MINUTES));
        return ['registration_token' => $token, 'expires_in' => self::REGISTRATION_CODE_TTL_MINUTES * 60];
    }

    public function verifyRegistrationToken(string $token, string $code): User
    {
        $invalid = fn () => ValidationException::withMessages(['code' => ['This code has expired or is invalid. Please register again.']]);
        try {
            $payload = json_decode(Crypt::decryptString($token), true);
        } catch (\Throwable) {
            throw $invalid();
        }
        if (! is_array($payload) || ! isset($payload['email'], $payload['code'], $payload['expires_at'], $payload['password_hash'], $payload['name'])) throw $invalid();
        if (now()->greaterThan(Carbon::parse($payload['expires_at'])) || ! hash_equals($payload['code'], $code)) throw $invalid();
        if ($this->emailExists($payload['email'])) {
            throw ValidationException::withMessages(['email' => ['This email is already registered. Please sign in instead.']]);
        }
        return $this->createVerifiedUser([
            'name' => $payload['name'], 'email' => $payload['email'], 'password' => $payload['password_hash'],
            'registration_source' => 'frontend', 'status' => User::STATUS_APPROVED, 'approved_at' => now(),
        ]);
    }

    private function createVerifiedUser(array $attributes): User
    {
        $user = $this->repository->createUser($attributes);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole('Normal');
        $this->subscriptions->ensureFreeSubscription($user);
        event(new Registered($user));
        return $user;
    }

    public function deleteAvatar(string $path): void { $this->repository->deleteAvatar($path); }
    public function logout(User $user): void { $this->repository->deleteCurrentToken($user); }
    public function updateProfile(User $user, array $data): User { return $this->repository->updateProfile($user, $data); }

    public function updatePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['The current password is incorrect.']]);
        }
        $this->repository->updatePassword($user, Hash::make($newPassword));
    }

    public function updateAvatar(User $user, UploadedFile $file): string
    {
        if ($user->avatar) $this->repository->deleteAvatar($user->avatar);
        $path = $this->repository->storeAvatar($file);
        $this->repository->setAvatar($user, $path);
        return $path;
    }

    public function authenticatedToken(User $user, string $deviceName): string
    {
        return $this->repository->createToken($user, $deviceName);
    }

    public function sendPasswordResetLink(string $email): void
    {
        Password::sendResetLink(['email' => $email]);
    }

    public function resetPassword(array $credentials): void
    {
        $status = Password::reset($credentials, function (User $user, string $password): void {
            $this->repository->resetCredentials($user, Hash::make($password), Str::random(60));
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => ['This password reset link is invalid or has expired.']]);
        }
    }

    public function userPayload(User $user): array
    {
        $subscriptions = $this->repository->activeSubscriptions($user);
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_verified' => $user->hasVerifiedEmail(),
            'is_google' => $user->registration_source === 'google',
            'avatar_url' => $user->avatar_url,
            'roles' => $this->repository->roleNames($user),
            'permissions' => $this->repository->permissions($user)->all(),
            'subscription' => $subscriptions->map(fn ($sub) => [
                'id' => $sub->id,
                'status' => $sub->status,
                'starts_at' => $sub->starts_at?->format('Y-m-d'),
                'ends_at' => $sub->ends_at?->format('Y-m-d'),
                'plan' => $sub->plan ? [
                    'id' => $sub->plan->id,
                    'name' => $sub->plan->name,
                    'slug' => $sub->plan->slug,
                    'price' => $sub->plan->price,
                    'currency' => $sub->plan->currency,
                    'max_categories' => $sub->plan->max_categories,
                    'max_documents' => $sub->plan->max_documents,
                    'max_text_contents' => $sub->plan->max_text_contents,
                    'max_storage_mb' => $sub->plan->max_storage_mb,
                ] : null,
            ]),
        ];
    }
}
