<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS  = 5;   // failed attempts allowed
    private const LOCKOUT_SECS  = 30;  // short lockout for classroom demo

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // One counter per email + IP address
        $key = Str::lower($credentials['email']) . '|' . $request->ip();

        // 1. Is the user currently locked out?
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withInput($request->only('email'))
                ->with('locked', $seconds)
                ->withErrors(['email' => "Account temporarily locked. Try again in {$seconds} seconds."]);
        }

        // 2. Check credentials (Laravel verifies against the hashed password)
        if (Auth::attempt($credentials)) {
            RateLimiter::clear($key);               // reset counter on success
            $request->session()->regenerate();      // prevent session fixation

            return redirect()->route('dashboard')
                ->with('success', 'Login successful. Failed-attempt counter reset.');
        }

        // 3. Wrong credentials: count the failure
        RateLimiter::hit($key, self::LOCKOUT_SECS);
        $used      = RateLimiter::attempts($key);
        $remaining = max(0, self::MAX_ATTEMPTS - $used);

        if ($remaining === 0) {
            $seconds = RateLimiter::availableIn($key);
            return back()
                ->withInput($request->only('email'))
                ->with('locked', $seconds)
                ->withErrors(['email' => "Too many failed attempts. Locked for {$seconds} seconds."]);
        }

        return back()
            ->withInput($request->only('email'))
            ->with('attempts', $used)
            ->withErrors(['email' => "Invalid credentials. Failed attempts: {$used} of " . self::MAX_ATTEMPTS . ". Remaining: {$remaining}."]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('dashboard')->with('success', 'You have been logged out.');
    }
}