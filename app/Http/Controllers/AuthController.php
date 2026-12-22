<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function showRegister(): View
    {
        abort_unless(config('app.registration'), 404);

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless(config('app.registration'), 404);

        $request->merge(['email' => Str::lower((string) $request->string('email'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'confirmed', Password::min(8), 'max:72'],
        ]);

        Auth::login(User::create($data));
        $request->session()->regenerate();

        return redirect()->route('timeline');
    }

    public function showLogin(): View
    {
        // The page reveals these passwords, so production never shows them.
        $demo = app()->isProduction() ? collect() : collect(DatabaseSeeder::ACCOUNTS);
        $existing = User::whereIn('email', $demo->pluck('email'))->pluck('email');

        return view('auth.login', ['demoAccounts' => $demo->whereIn('email', $existing)]);
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower((string) $request->string('email'))]);
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.$credentials['email'].'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['email' => 'That email and password do not match.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('timeline'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
