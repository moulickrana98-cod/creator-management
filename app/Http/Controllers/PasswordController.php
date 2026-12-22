<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PasswordController extends Controller
{
    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $this->lowercaseEmail($request);
        $data = $request->validate(['email' => ['required', ...User::EMAIL_RULES]]);

        $this->requireEmailSetup('This site cannot send email yet. Ask the site owner to reset your password.');
        try {
            Password::sendResetLink($data);
        } catch (Throwable $e) {
            report($e);
            if (app()->isLocal()) {
                throw ValidationException::withMessages([
                    'email' => 'The email could not be sent. Check the MAIL_ settings in .env. The reason is in storage/logs/laravel.log.',
                ]);
            }
        }

        // The reply is the same in every case, so it never reveals who has an account.
        return back()->with('status', 'If an account uses that email, a reset link is on its way. It works for 60 minutes.');
    }

    public function showReset(Request $request, string $token): View
    {
        $email = $request->query('email');

        return view('auth.reset-password', ['token' => $token, 'email' => is_string($email) ? $email : '']);
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->lowercaseEmail($request);
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', ...User::EMAIL_RULES],
            'password' => ['required', 'string', PasswordRule::defaults()],
            'password_confirmation' => ['required', 'string', 'same:password'],
        ], ['password_confirmation.same' => 'The passwords do not match.']);

        $status = Password::reset($data, function (User $user, string $password) {
            $this->save($user, $password);
            // The link reached this address, which is all that confirming it would prove.
            $user->markEmailAsVerified();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'This reset link is wrong or has expired. Ask for a new one.',
            ]);
        }

        return redirect()->route('login')->with('status', 'Password changed. Log in with your new password.');
    }

    public function showChange(): View
    {
        return view('auth.change-password');
    }

    public function change(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'current_password'],
            'password' => ['required', 'string', 'different:current_password', PasswordRule::defaults()],
            'password_confirmation' => ['required', 'string', 'same:password'],
        ], [
            'current_password.current_password' => 'That is not your current password.',
            'password.different' => 'Choose a password that is different from your current one.',
            'password_confirmation.same' => 'The passwords do not match.',
        ]);

        $user = $request->user();
        $this->save($user, $data['password']);
        // Keeps this device logged in. The auth.session middleware logs out every other one.
        Auth::login($user, $request->hasCookie(Auth::guard()->getRecallerName()));

        return back()->with('status', 'Password changed. Your other devices have been logged out.');
    }

    private function save(User $user, string $password): void
    {
        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
    }
}
