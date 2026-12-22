<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\EmailCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/** Confirms an email address with a short code. A new code replaces the one before it. */
class EmailVerification
{
    public const MINUTES = 10;

    public const MAX_TRIES = 5;

    public function send(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->key($user), $this->hash($user, $code), now()->addMinutes(self::MINUTES));
        RateLimiter::clear($this->key($user).':tries');
        $user->notify(new EmailCode($code));
    }

    /** Returns null when the code is right, or the reason it was refused. */
    public function check(User $user, string $code): ?string
    {
        $expected = Cache::get($this->key($user));
        if ($expected === null) {
            return 'This code has expired. Send a new one.';
        }
        // Every try is counted before the comparison, so tries sent at the same moment cannot slip past the limit.
        $tries = RateLimiter::hit($this->key($user).':tries', self::MINUTES * 60);
        if ($tries > self::MAX_TRIES) {
            Cache::forget($this->key($user));

            return 'Too many wrong codes. Send a new one.';
        }
        if (! hash_equals($expected, $this->hash($user, $code))) {
            return 'That code is not right. Use the one in the newest email.';
        }
        Cache::forget($this->key($user));
        $user->markEmailAsVerified();

        return null;
    }

    private function key(User $user): string
    {
        return 'email-code:'.$user->getKey();
    }

    private function hash(User $user, string $code): string
    {
        return hash_hmac('sha256', $user->email.'|'.$code, config('app.key'));
    }
}
