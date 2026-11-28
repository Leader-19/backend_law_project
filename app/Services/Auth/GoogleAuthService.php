<?php

namespace App\Services\Auth;

use App\Interfaces\Auth\GoogleAuthInterface;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class GoogleAuthService
{
    public function __construct(
        private readonly GoogleAuthInterface $repository,
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function redirectToProvider(string $redirectUri, array $stateData): RedirectResponse
    {
        return Socialite::driver('google')
            ->stateless()
            ->redirectUrl($redirectUri)
            ->with([
                'state' => base64_encode(json_encode($stateData)),
                'prompt' => 'select_account',
            ])
            ->redirect();
    }

    public function decodeState(mixed $encodedState): array
    {
        if ($encodedState === null || $encodedState === '') {
            return [];
        }
        if (! is_string($encodedState)) {
            Log::warning('Failed to decode Google OAuth state', ['state' => $encodedState]);

            return [];
        }

        try {
            $decoded = json_decode(base64_decode($encodedState), true);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $exception) {
            Log::warning('Failed to decode Google OAuth state', ['state' => $encodedState]);

            return [];
        }
    }

    public function providerUser(string $redirectUri)
    {
        return Socialite::driver('google')
            ->stateless()
            ->redirectUrl($redirectUri)
            ->user();
    }

    public function loginBackendUser(User $user): void
    {
        Auth::login($user, true);
    }

    public function createAccessToken(User $user): string
    {
        return $user->createToken('google-oauth')->plainTextToken;
    }

    public function logCancellation(?string $error): void
    {
        Log::info('Google OAuth cancelled or denied', ['error' => $error]);
    }

    public function logCallbackFailure(\Throwable $exception): void
    {
        Log::error('Google Auth Callback Error: '.$exception->getMessage(), [
            'trace' => $exception->getTraceAsString(),
        ]);
    }

    public function userFromGoogle($googleUser): User
    {
        $email = $googleUser->getEmail();
        if (empty($email)) throw new \RuntimeException('No email address provided by Google account.');

        $user = $this->repository->findOrCreate($email, [
            'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: 'Google user',
            'password' => Hash::make(Str::random(48)),
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
            'email_verified_at' => now(),
            'registration_source' => 'google',
        ]);

        if (! $user->email_verified_at) $user->email_verified_at = now();
        if ($user->status === User::STATUS_PENDING && ! $user->approved_at) {
            $user->status = User::STATUS_APPROVED;
            $user->approved_at = now();
        }
        $this->repository->save($user);
        $this->repository->assignNormalRole($user);
        $this->subscriptions->ensureFreeSubscription($user);
        if (! $user->avatar && $googleUser->getAvatar()) $this->cacheGoogleAvatar($user, $googleUser->getAvatar());

        return $user;
    }

    private function cacheGoogleAvatar(User $user, string $avatarUrl): void
    {
        try {
            $response = Http::timeout(5)->get($avatarUrl);
            if (! $response->successful()) return;
            $contentType = $response->header('Content-Type', '');
            $extension = match (true) {
                str_contains($contentType, 'png') => 'png',
                str_contains($contentType, 'webp') => 'webp',
                default => 'jpg',
            };
            $path = 'avatars/'.Str::uuid().'.'.$extension;
            $this->repository->storeAvatar($path, $response->body());
            $user->update(['avatar' => $path]);
        } catch (\Throwable $exception) {
            Log::warning('Failed to cache Google avatar', ['user_id' => $user->id, 'exception' => $exception->getMessage()]);
        }
    }
}
