<?php

namespace App\Providers;

use Closure;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The login limit counts attempts per visitor address, so the real one is needed.
        if (config('app.trusted_proxies')) {
            TrustProxies::at(config('app.trusted_proxies'));
        }
        // Hosts often handle HTTPS in front of PHP, so links would otherwise be built as http.
        if (str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // public/validate.js and components/password-rules.blade.php show the same rules.
        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols()->rules([
            function (string $attribute, mixed $value, Closure $fail) {
                // bcrypt ignores everything after 72 bytes and cannot hash a null byte.
                if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                    $fail('The password is too long or has a character that cannot be used.');
                }
            },
        ]));

        // The address in a request can be forged, so emailed links use the configured one when there is one.
        ResetPassword::createUrlUsing(function (object $user, string $token) {
            $path = route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false);

            return str_starts_with(config('app.url'), 'https://') ? rtrim(config('app.url'), '/').$path : url($path);
        });
    }
}
