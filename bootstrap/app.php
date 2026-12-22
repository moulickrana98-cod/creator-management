<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

// "artisan serve" passes APP_ENV to its server, which makes Laravel read .env.local instead of .env.
// Vercel's command line tool creates a .env.local that has none of this app's settings.
if (PHP_SAPI === 'cli-server') {
    unset($_SERVER['APP_ENV'], $_ENV['APP_ENV']);
    putenv('APP_ENV');
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Forms show the limit next to the fields instead of a bare error page.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }
            $seconds = $e->getHeaders()['Retry-After'] ?? 60;
            $wait = $seconds > 90 ? ceil($seconds / 60).' minutes' : $seconds.' seconds';

            return back()
                ->withInput($request->only('name', 'email'))
                ->withErrors(['throttle' => "Too many attempts. Try again in {$wait}."]);
        });
    })->create();
