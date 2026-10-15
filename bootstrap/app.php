<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureActiveClinicUser;
use App\Http\Middleware\EnsureUserHasPermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureUserHasRole::class, 'permission' => EnsureUserHasPermission::class, 'clinic.active' => EnsureActiveClinicUser::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (InvalidSignatureException $exception, Request $request) {
            if ($request->routeIs('verification.verify') && $request->user()) {
                return redirect()->route('verification.notice')->with('status', 'That verification link is invalid or expired. Request a new one below.');
            }

            return null;
        });
    })->create();
