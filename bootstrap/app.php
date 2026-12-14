<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Support\ApiEnvelope;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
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
            ? ApiEnvelope::error('too_many_requests', 'Too many requests.', 429) : null);

        $exceptions->render(fn (HttpExceptionInterface $e, Request $r) => $r->is('api/*')
            ? ApiEnvelope::error('http_error', $e->getMessage() ?: 'Request failed.', $e->getStatusCode()) : null);

        // Hide internals in production; keep Laravel's debug output locally.
        $exceptions->render(fn (Throwable $e, Request $r) => $r->is('api/*') && ! config('app.debug')
            ? ApiEnvelope::error('server_error', 'Something went wrong.', 500) : null);
    })->create();
