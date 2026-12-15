<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const ATTEMPT_WINDOW_SECONDS = 30;

    private const WAIT_SECONDS = [15, 30, 60, 120, 1800];

    public function showLogin(Request $request): View
    {
        $lockoutKey = $request->session()->get('login_lockout_key');
        $lockout = $lockoutKey ? Cache::get($lockoutKey) : null;
        $retryIn = max(0, ($lockout['until'] ?? 0) - now()->timestamp);

        if ($lockoutKey && $retryIn === 0) {
            $request->session()->forget(['login_lockout_key', 'login_lockout_email']);
        }

        return view('auth.login', [
            'retryIn' => $retryIn,
            'lockedEmail' => $request->session()->get('login_lockout_email'),
            'suspended' => isset($lockout['rounds']) || isset($lockout['failures'])
                ? ($lockout['rounds'] ?? $lockout['failures']) === count(self::WAIT_SECONDS)
                : ($lockout['level'] ?? 0) === 4,
            'maxAttempts' => self::MAX_ATTEMPTS,
            'attemptWindowSeconds' => self::ATTEMPT_WINDOW_SECONDS,
            'waitSeconds' => self::WAIT_SECONDS,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $attemptKey = Str::lower($credentials['email']).'|'.$request->ip();
        $lockoutKey = 'login:lockout:'.hash('sha256', $attemptKey);

        try {
            return Cache::lock($lockoutKey.':mutex', 15)->block(3, function () use ($request, $credentials, $lockoutKey): RedirectResponse {
                $failureKey = $lockoutKey.':attempts';
                $lockout = Cache::get($lockoutKey);

                if (($lockout['until'] ?? 0) > now()->timestamp) {
                    return $this->throttledResponse($request, $lockoutKey);
                }

                if (Auth::attempt($credentials)) {
                    RateLimiter::clear($failureKey);
                    Cache::forget($lockoutKey);
                    $request->session()->forget(['login_lockout_key', 'login_lockout_email']);
                    $request->session()->regenerate();

                    return redirect()->route('dashboard')
                        ->with('success', 'Login successful. Failed-attempt counter reset.');
                }

                $attempts = RateLimiter::hit($failureKey, self::ATTEMPT_WINDOW_SECONDS);
                if ($attempts < self::MAX_ATTEMPTS) {
                    $remaining = self::MAX_ATTEMPTS - $attempts;

                    return redirect()->route('login')
                        ->withInput($request->only('email'))
                        ->withErrors(['email' => "Invalid credentials. Attempts left before the wait starts: {$remaining}."]);
                }

                $rounds = ($lockout['rounds'] ?? 0) % count(self::WAIT_SECONDS) + 1;
                $now = now();
                Cache::put($lockoutKey, [
                    'rounds' => $rounds,
                    'until' => $now->timestamp + self::WAIT_SECONDS[$rounds - 1],
                ], $now->copy()->addDay());
                RateLimiter::clear($failureKey);

                return $this->throttledResponse($request, $lockoutKey);
            });
        } catch (LockTimeoutException) {
            return redirect()->route('login')
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Sign-in is busy. Try again shortly.']);
        }
    }

    private function throttledResponse(Request $request, string $lockoutKey): RedirectResponse
    {
        $request->session()->put([
            'login_lockout_key' => $lockoutKey,
            'login_lockout_email' => $request->input('email'),
        ]);

        return redirect()->route('login')->withInput($request->only('email'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('dashboard')->with('success', 'You have been logged out.');
    }
}
