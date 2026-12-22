<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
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

        $this->lowercaseEmail($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^\P{Cc}+$/u'],
            'email' => ['bail', 'required', ...User::EMAIL_RULES, 'unique:users'],
            'password' => ['required', 'string', Password::defaults()],
            'password_confirmation' => ['required', 'string', 'same:password'],
        ], [
            'email.unique' => 'An account already uses that email. Log in instead.',
            'password_confirmation.same' => 'The passwords do not match.',
        ]);

        $this->requireEmailSetup('This site cannot send email yet, so new accounts cannot be confirmed. Ask the site owner.');

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();
        $page = redirect()->route('verification.notice');

        return $this->sendVerification($user)
            ? $page
            : $page->withErrors(['code' => 'Your account is ready, but the email could not be sent. Send a new code.']);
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
        $this->lowercaseEmail($request);
        $credentials = $request->validate([
            'email' => ['required', ...User::EMAIL_RULES],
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
