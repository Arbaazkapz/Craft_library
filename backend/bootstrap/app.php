<?php

use App\Health;
use App\RequestContext;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(RequestContext::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $error) {
            if (! app()->environment('testing', 'local')) {
                Log::error('studio.exception', ['class' => $error::class, 'route' => app()->runningInConsole() ? 'console' : request()->route()?->uri()]);

                return false;
            }
        });
        // Another request holds the purchase lock. The app retries on 503.
        $exceptions->render(fn (LockTimeoutException $e) => response()->json(['message' => 'Busy. Try again shortly.'], 503));
        // Say plainly that the database is down, so the app can wait and retry. No detail of the fault is included.
        $exceptions->render(fn (PDOException $e, Request $request) => $request->is('api/*') && Health::databaseUnreachable($e)
            ? response()->json(['message' => 'The library is temporarily unavailable.', 'code' => 'database_unavailable'], 503)
            : null);
        $exceptions->dontFlash(['secret', 'token', 'code', 'state', 'password', 'password_confirmation', 'current_password']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
