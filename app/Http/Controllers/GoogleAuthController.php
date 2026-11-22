<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $intent = in_array($request->query('intent'), ['login', 'register'], true)
            ? $request->query('intent')
            : 'login';

        if (!$this->isGoogleConfigured()) {
            $route = $intent === 'register' ? 'register' : 'login';

            return redirect()->route($route)->with(
                'google_error',
                __('Google authentication is not configured yet.')
            );
        }

        $request->session()->put('google_auth_intent', $intent);

        return Socialite::driver('google')->redirect();
    }

    public function redirectForBind(Request $request): RedirectResponse
    {
        if (!$this->isGoogleConfigured()) {
            return redirect()->route('dashboard.profile')->with(
                'google_error',
                __('Google authentication is not configured yet.')
            );
        }

        $request->session()->put('google_auth_intent', 'bind');

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $intent = $request->session()->pull(
            'google_auth_intent',
            Auth::check() ? 'bind' : 'login'
        );

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return $this->redirectOnFailure($intent, __('Google authentication failed or was cancelled. Please try again.'));
        }

        $googleId = (string) $googleUser->getId();
        $googleEmail = strtolower(trim((string) $googleUser->getEmail()));
        $googleName = (string) ($googleUser->getName() ?? '');

        if ($googleId === '' || $googleEmail === '') {
            return $this->redirectOnFailure($intent, __('Could not retrieve email address from Google account.'));
        }

        if ($intent === 'bind') {
            return $this->handleBind($googleId, $googleEmail);
        }

        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        if ($intent === 'register') {
            return $this->handleRegister($request, $googleId, $googleEmail, $googleName);
        }

        return $this->handleLogin($request, $googleId, $googleEmail, $googleName);
    }

    protected function handleBind(string $googleId, string $googleEmail): RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login')->with(
                'google_error',
                __('Please log in first to bind your Google account.')
            );
        }

        $alreadyUsed = User::where('google_id', $googleId)
            ->where('id', '!=', $user->id)
            ->exists();

        if ($alreadyUsed) {
            return redirect()->route('dashboard.profile')->with(
                'google_error',
                __('This Google account is already linked to another user.')
            );
        }

        $user->update([
            'google_id' => $googleId,
            'google_email' => $googleEmail,
        ]);

        return redirect()->route('dashboard.profile')->with(
            'google_success',
            __('Google account has been linked successfully.')
        );
    }

    protected function handleRegister(Request $request, string $googleId, string $googleEmail, string $googleName): RedirectResponse
    {
        $existingByGoogle = User::where('google_id', $googleId)->first();
        if ($existingByGoogle) {
            return $this->loginExistingUser($request, $existingByGoogle);
        }

        if (User::where('email', $googleEmail)->exists()) {
            return redirect()->route('login')->with(
                'google_error',
                __('An account with this email already exists. Please log in with your password and bind your Google account from Profile.')
            );
        }

        $request->session()->put('google_register', [
            'google_id' => $googleId,
            'email' => $googleEmail,
            'name' => $googleName,
        ]);

        return redirect()->route('register');
    }

    protected function handleLogin(Request $request, string $googleId, string $googleEmail, string $googleName): RedirectResponse
    {
        $user = User::where('google_id', $googleId)->first();

        if ($user) {
            return $this->loginExistingUser($request, $user);
        }

        if (User::where('email', $googleEmail)->exists()) {
            return redirect()->route('login')->with(
                'google_error',
                __('An account with this email already exists but is not linked to Google. Please log in with your password and bind Google in Profile settings.')
            );
        }

        $request->session()->put('google_register', [
            'google_id' => $googleId,
            'email' => $googleEmail,
            'name' => $googleName,
        ]);

        return redirect()->route('register')->with(
            'google_info',
            __('No account found for this Google account. Complete your registration below.')
        );
    }

    protected function loginExistingUser(Request $request, User $user): RedirectResponse
    {
        if ($user->is_suspended) {
            $msg = 'Your account has been suspended.';
            if ($user->suspended_note) {
                $msg .= ' Reason: ' . $user->suspended_note;
            }

            return redirect()->route('login')->withErrors([
                'login' => $msg,
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    protected function redirectOnFailure(string $intent, string $message): RedirectResponse
    {
        if ($intent === 'bind' && Auth::check()) {
            return redirect()->route('dashboard.profile')->with('google_error', $message);
        }

        if ($intent === 'register') {
            return redirect()->route('register')->with('google_error', $message);
        }

        return redirect()->route('login')->with('google_error', $message);
    }

    protected function isGoogleConfigured(): bool
    {
        return !empty(config('services.google.client_id'))
            && !empty(config('services.google.client_secret'));
    }
}
