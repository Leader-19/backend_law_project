<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Auth\VerifyRegistrationRequest;
use App\Http\Requests\Auth\ApiLoginRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateApiPasswordRequest;
use App\Http\Requests\Auth\UpdateAvatarRequest;
use App\Models\User;
use App\Services\Auth\ApiAuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly ApiAuthService $auth) {}
    /**
     * No User row is created here. The full signup is encrypted into a
     * registration_token the client holds onto; the account is only ever
     * persisted once verifyRegistration() confirms the emailed code.
     */
    public function register(RegisterRequest $request)
    {
        $validated = $request->validated();
        try {
            $registration = $this->auth->startRegistration($validated);
        } catch (\Throwable $exception) {
            return $this->error('We could not send the verification email right now. Please try again in a moment.', 503, $exception);
        }

        return $this->success('We sent a verification code to your email. Enter it to finish creating your account.', $registration);
    }

    /**
     * Decrypts the registration_token from register(), checks the code and
     * expiry, and only now creates the User row - this is the single point
     * where a pending signup becomes a real account.
     */
    public function verifyRegistration(VerifyRegistrationRequest $request)
    {
        $validated = $request->validated();

        $user = $this->auth->verifyRegistrationToken($validated['registration_token'], $validated['code']);

        return $this->authenticatedResponse($user, $validated['device_name'] ?? 'api-client', 201);
    }

    public function login(ApiLoginRequest $request)
    {
        $validated = $request->validated();

        $result = $this->auth->authenticate($validated['email'], $validated['password']);

        if (! isset($result['user'])) {
            $body = ['message' => $result['message']];
            if (isset($result['requires_verification'])) {
                $body['requires_verification'] = true;
            }

            return response()->json($body, $result['status']);
        }

        return $this->authenticatedResponse($result['user'], $validated['device_name'] ?? 'api-client');
    }

    /** Send a public-site reset link without revealing whether an email exists. */
    public function forgotPassword(ForgotPasswordRequest $request)
    {
        $validated = $request->validated();

        $this->auth->sendPasswordResetLink($validated['email']);

        return $this->success('If an account exists for this email address, a password reset link has been sent.');
    }

    public function resetPassword(ResetPasswordRequest $request)
    {
        $validated = $request->validated();

        $this->auth->resetPassword($validated);

        return $this->success('Your password has been reset. You can now sign in.');
    }

    public function logout(Request $request)
    {
        $this->auth->logout($request->user());

        return response()->noContent();
    }

    public function profile(Request $request)
    {
        return response()->json(['user' => $this->auth->userPayload($request->user())]);
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $this->auth->updateProfile($request->user(), $request->validated());

        return $this->success($this->actorMessage('updated', 'profile'), [
            'user' => $this->auth->userPayload($user),
        ]);
    }

    public function updatePassword(UpdateApiPasswordRequest $request)
    {
        $validated = $request->validated();
        $this->auth->updatePassword($request->user(), $validated['current_password'], $validated['password']);

        return $this->success($this->actorMessage('updated', 'password'));
    }

    public function updateAvatar(UpdateAvatarRequest $request)
    {
        $user = $request->user();

        $this->auth->updateAvatar($user, $request->file('avatar'));

        return $this->success($this->actorMessage('updated', 'avatar'), [
            'avatar_url' => $user->avatar_url,
            'user' => $this->auth->userPayload($user),
        ]);
    }

    private function authenticatedResponse(User $user, string $deviceName, int $status = 200)
    {
        $token = $this->auth->authenticatedToken($user, $deviceName);

        return $this->success('Authenticated successfully.', [
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->auth->userPayload($user),
        ], $status);
    }

}
