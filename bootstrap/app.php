<?php

use App\Support\ApiEnvelope;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(fn (ValidationException $e, Request $r) => $r->is('api/*')
            ? ApiEnvelope::error('validation_failed', $e->getMessage(), 422, $e->errors()) : null);

        $exceptions->render(fn (AuthenticationException $e, Request $r) => $r->is('api/*')
            ? ApiEnvelope::error('unauthenticated', 'Unauthenticated.', 401) : null);

        $exceptions->render(fn (AccessDeniedHttpException $e, Request $r) => $r->is('api/*')
            ? ApiEnvelope::error('forbidden', 'You are not allowed to do this.', 403) : null);

        // Fixed text: the default message leaks model class names.
        $exceptions->render(fn (NotFoundHttpException $e, Request $r) => $r->is('api/*')
            ? ApiEnvelope::error('not_found', 'Not found.', 404) : null);

        $exceptions->render(fn (TooManyRequestsHttpException $e, Request $r) => $r->is('api/*')
            ? ApiEnvelope::error('rate_limited', 'Too many requests.', 429) : null);

        $exceptions->render(fn (HttpExceptionInterface $e, Request $r) => $r->is('api/*')
            ? ApiEnvelope::error(
                $e->getStatusCode() === 500 ? 'server_error' : 'http_error',
                $e->getStatusCode() === 500 ? 'Something went wrong.' : ($e->getMessage() ?: 'Request failed.'),
                $e->getStatusCode(),
            ) : null);

        // API failures keep one generic shape even in local debug mode.
        $exceptions->render(fn (Throwable $e, Request $r) => $r->is('api/*')
            ? ApiEnvelope::error('server_error', 'Something went wrong.', 500) : null);
    })->create();
