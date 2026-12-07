<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Show the login form.
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Handle login request.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $emailKey = 'login:account:'.hash('sha256', Str::lower($credentials['email']).'|'.$request->ip());
        $ipKey = 'login:ip:'.$request->ip();
        if (RateLimiter::tooManyAttempts($emailKey, 5) || RateLimiter::tooManyAttempts($ipKey, 60)) {
            $retryAfter = max(RateLimiter::availableIn($emailKey), RateLimiter::availableIn($ipKey));

            return response(__('Too many login attempts. Please try again later.'), 429)
                ->header('Retry-After', max(1, $retryAfter));
        }

        RateLimiter::hit($emailKey, 60);
        if (Auth::attempt($credentials, $request->filled('remember'))) {
            RateLimiter::clear($emailKey);
            $request->session()->regenerate();

            return redirect()->intended('/');
        }

        RateLimiter::hit($ipKey, 60);
        return back()->withErrors([
            'email' => __('The provided credentials do not match our records.'),
        ])->onlyInput('email');
    }

    /**
     * Handle logout request.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
