<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Auth\ResendVerificationRequest;
use App\Services\Users\EmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    /**
     * Handle the signed verification link from the email. Deliberately not
     * guarded by "auth" - the browser tab that opens this link has no
     * Bearer token to send, so this validates the signature + hash itself
     * instead of relying on an authenticated session.
     */
    public function verify(Request $request, string $id, string $hash, EmailVerificationService $verification): RedirectResponse
    {
        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');
        if (! $verification->verify($id, $hash)) {
            return redirect()->away("{$frontendUrl}/login?verified=0");
        }

        return redirect()->away("{$frontendUrl}/login?verified=1");
    }

    /**
     * Resend the verification email. Mirrors forgotPassword's anti-enumeration
     * style: same response whether or not the account exists.
     */
    public function resend(ResendVerificationRequest $request, EmailVerificationService $verification)
    {
        $validated = $request->validated();

        $verification->resend($validated['email']);

        return $this->success('If an account exists for this email and is not yet verified, a new verification link has been sent.');
    }
}
