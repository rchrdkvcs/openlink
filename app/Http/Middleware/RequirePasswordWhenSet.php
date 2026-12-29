<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePasswordWhenSet
{
    public function __construct(private readonly RequirePassword $requirePassword) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->hasPassword()) {
            return $next($request);
        }

        return $this->requirePassword->handle($request, $next);
    }
}
