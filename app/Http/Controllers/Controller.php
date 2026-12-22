<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

abstract class Controller
{
    /** Emails are stored in lower case. Anything that is not text is left for validation to refuse. */
    protected function lowercaseEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
    }

    protected function requireEmailSetup(string $message): void
    {
        if (app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true)) {
            throw ValidationException::withMessages(['email' => $message]);
        }
    }

    protected function sendVerification(User $user): bool
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        return true;
    }
}
