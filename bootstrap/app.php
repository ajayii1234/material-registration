<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'approver' => \App\Http\Middleware\EnsureUserIsApprover::class,
            'it' => \App\Http\Middleware\EnsureUserIsIt::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A page left open until the session/CSRF token expired should send the
        // user back to the sign-in page instead of showing "419 Page Expired".
        // Laravel converts the token mismatch into a 419 HttpException before
        // the render callbacks run, so the status is what identifies it here.
        $exceptions->render(function (HttpException $exception, Request $request) {
            if ($exception->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your session has expired. Please sign in again.',
                ], 419);
            }

            return redirect()
                ->route('login')
                ->with('status', 'Your session expired. Please sign in again.');
        });
    })->create();
