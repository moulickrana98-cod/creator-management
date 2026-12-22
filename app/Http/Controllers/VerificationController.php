<?php

namespace App\Http\Controllers;

use App\Services\EmailVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail() ? redirect()->route('timeline') : view('auth.verify-email');
    }

    public function verify(Request $request, EmailVerification $verification): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('timeline');
        }
        if (is_string($request->input('code'))) {
            // A pasted code may contain spaces.
            $request->merge(['code' => preg_replace('/\s+/', '', $request->input('code'))]);
        }
        $data = $request->validate(
            ['code' => ['bail', 'required', 'string', 'regex:/^[0-9]{6}$/D']],
            ['code.required' => 'Enter the code from the email.', 'code.regex' => 'The code has 6 digits.'],
        );
        if ($problem = $verification->check($request->user(), $data['code'])) {
            throw ValidationException::withMessages(['code' => $problem]);
        }

        return redirect()->route('timeline')->with('status', 'Email confirmed. Welcome!');
    }

    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('timeline');
        }

        return $this->sendVerification($request->user())
            ? back()->with('status', 'We sent a new code. Check your spam folder too.')
            : back()->withErrors(['code' => 'The email could not be sent. Try again in a few minutes.']);
    }
}
