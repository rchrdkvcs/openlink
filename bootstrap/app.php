<?php

use App\Http\Middleware\ApplyEdgeHeaders;
use App\Http\Middleware\EnsureEmailIsVerifiedWhenRequired;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequirePasswordWhenSet;
use App\Http\Responses\ErrorPageResponder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Sentry\Laravel\Integration;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(ApplyEdgeHeaders::class);
        $middleware->alias([
            'verified' => EnsureEmailIsVerifiedWhenRequired::class,
            'password.confirm' => RequirePasswordWhenSet::class,
        ]);
        $middleware->encryptCookies(except: ['sidebar_state']);
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_TRAEFIK);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->routeIs('short-links.routing-preview') || $request->expectsJson(),
        );

        $exceptions->render(fn (TransportExceptionInterface $exception, Request $request) => $request->routeIs('verification.send') && ! $request->expectsJson()
            ? back()->withErrors(['email' => 'We could not send the verification email. Check the mail configuration and try again.'])
            : null);

        $exceptions->respond(
            fn (Response $response, Throwable $exception, Request $request) => app(ErrorPageResponder::class)->toResponse($request, $response),
        );
    })->create();
