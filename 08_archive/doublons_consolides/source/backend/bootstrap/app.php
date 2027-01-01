<?php

use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\IdempotencyMiddleware;
use App\Http\Middleware\LoginRateLimit;
use App\Http\Middleware\RequestCorrelationId;
use App\Http\Middleware\RequireActiveUser;
use App\Http\Middleware\VerifyMatigoPermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [RequestCorrelationId::class, ForceJsonResponse::class]);
        $middleware->alias([
            'active.user' => RequireActiveUser::class,
            'matigo.permission' => VerifyMatigoPermission::class,
            'matigo.login' => LoginRateLimit::class,
            'matigo.idempotent' => IdempotencyMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e) => $request->is('api/*'));
        $exceptions->render(function (Throwable $e, Request $request) {
            if (!$request->is('api/*')) return null;
            $status = $e instanceof \Illuminate\Auth\AuthenticationException ? 401 :
                ($e instanceof \Illuminate\Auth\Access\AuthorizationException ? 403 :
                ($e instanceof \Illuminate\Validation\ValidationException ? 422 :
                ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ? $e->getStatusCode() : 500)));
            $message = $status >= 500 ? 'Une erreur interne est survenue.' : $e->getMessage();
            return response()->json(['success'=>false,'message'=>$message,'errors'=>$status===422 ? $e->errors() : null,'meta'=>['request_id'=>$request->attributes->get('request_id')]], $status);
        });
    })->create();
