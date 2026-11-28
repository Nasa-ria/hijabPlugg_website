<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'signed' => \App\Http\Middleware\ValidateSignature::class,
            'admin' => \App\Http\Middleware\IsAdmin::class,
            'admin.access' => \App\Http\Middleware\AdminAccess::class,
        ]);
        // Railway terminates HTTPS at its proxy; trust its X-Forwarded-* headers so URLs are generated as https://
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: ['payment/webhook']);
        // Data-saver cookies are read by JavaScript too (no secrets in them), so they aren't encrypted
        // fuyy8r uyrwuer
        $middleware->encryptCookies(except: ['data_saver', 'data_saver_auto']);
        $middleware->web(append: [\App\Http\Middleware\TrackPageView::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // API routes always answer in JSON (validation errors included), even without an Accept header
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());

        // Expired form (419): send the visitor back to the form with a fresh token instead of an error page.
        // Their typed input is kept, except passwords.
        // (Laravel converts TokenMismatchException to an HttpException with status 419 before this runs.)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            return redirect()->back()
                ->withInput($request->except(['_token', 'password', 'password_confirmation', 'current_password']))
                ->with('error', 'Your session expired. Please try again.');
        });
    })->create();
