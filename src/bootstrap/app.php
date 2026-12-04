<?php

use App\Enums\ErrorCode;
use App\Exceptions\CapacityException;
use App\Http\Middleware\FailOpenRateLimit;
use App\Http\Middleware\IdentifyCaller;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [
            IdentifyCaller::class,
            FailOpenRateLimit::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(CapacityException::class);

        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $errorResponse = static fn(ErrorCode $code, string $message, array $details = [], array $headers = []) => response()->json([
            'error' => [
                'code' => $code->value,
                'message' => $message,
                'details' => $details === [] ? (object)[] : $details,
            ],
        ], $code->status(), $headers);

        $exceptions->render(function (CapacityException $e, Request $request) use ($errorResponse) {
            if (!$request->is('api/*')) {
                return null;
            }

            return $errorResponse($e->errorCode, $e->getMessage(), $e->details, $e->headers);
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($errorResponse) {
            if (!$request->is('api/*')) {
                return null;
            }

            return $errorResponse(
                ErrorCode::VALIDATION_ERROR,
                $e->getMessage(),
                ['errors' => $e->errors()],
            );
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) use ($errorResponse) {
            if (!$request->is('api/*')) {
                return null;
            }

            return $errorResponse(ErrorCode::NOT_FOUND, 'Resource not found.');
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($errorResponse) {
            if (!$request->is('api/*')) {
                return null;
            }

            return $errorResponse(ErrorCode::INTERNAL_ERROR, 'An internal error occurred.');
        });
    })->create();
