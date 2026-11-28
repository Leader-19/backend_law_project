<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\GoogleAuthRedirectRequest;
use App\Services\Auth\GoogleAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GoogleAuthController extends Controller
{
    public function redirect(GoogleAuthRedirectRequest $request, GoogleAuthService $googleAuth): RedirectResponse
    {
        $source = $request->validated('source', 'frontend');
        $frontendUrl = $request->validated('frontend_url', config('services.frontend.url', 'http://localhost:3000'));
        $redirectUri = $this->resolveRedirectUri($request);

        $stateData = [
            'source' => $source,
            'redirect_uri' => $redirectUri,
            'frontend_url' => $frontendUrl,
        ];

        return $googleAuth->redirectToProvider($redirectUri, $stateData);
    }

    public function callback(Request $request, GoogleAuthService $googleAuth): RedirectResponse
    {
        $stateData = $googleAuth->decodeState($request->query('state'));

        $source = $stateData['source'] ?? $request->query('source', 'frontend');
        $redirectUri = $stateData['redirect_uri'] ?? $this->resolveRedirectUri($request);
        $frontendUrl = $stateData['frontend_url'] ?? config('services.frontend.url', 'http://localhost:3000');

        // Check if user cancelled or Google returned an error
        if ($request->has('error')) {
            $googleAuth->logCancellation($request->query('error'));
            if ($source === 'backend') {
                return redirect()->route('login')->withErrors(['email' => 'Google sign-in was cancelled or access was denied.']);
            }

            return redirect()->away(rtrim((string) $frontendUrl, '/').'/login?google_error=1');
        }

        try {
            $googleUser = $googleAuth->providerUser($redirectUri);

            $user = $googleAuth->userFromGoogle($googleUser);

            if ($source === 'backend') {
                $googleAuth->loginBackendUser($user);
                $request->session()->regenerate();

                return redirect()->intended(route('dashboard'));
            }

            $token = $googleAuth->createAccessToken($user);

            return redirect()->away(rtrim((string) $frontendUrl, '/').'/auth/google/callback?'.http_build_query(['token' => $token]));
        } catch (\Throwable $e) {
            $googleAuth->logCallbackFailure($e);

            if ($source === 'backend') {
                return redirect()->route('login')->withErrors(['email' => 'Google sign-in failed. Please try again.']);
            }

            return redirect()->away(rtrim((string) $frontendUrl, '/').'/login?google_error=1');
        }
    }

    protected function resolveRedirectUri(Request $request): string
    {
        $configured = config('services.google.redirect');

        if (! empty($configured)) {
            return $configured;
        }

        return url('/auth/google/callback');
    }

    /**
     * Download Google's avatar once and store our own copy. A failure here
     * (Google down, rate limited, etc.) must never block sign-in - the user
     * just falls back to the default placeholder avatar.
     */
}
