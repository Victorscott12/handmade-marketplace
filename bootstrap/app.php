<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Team authorization middleware (see docs/CONVENTIONS.md)
        $middleware->alias([
            'role'          => \App\Http\Middleware\RoleMiddleware::class,
            'shop.approved' => \App\Http\Middleware\EnsureShopApproved::class,
        ]);

        // Signed-in users visiting login/register are redirected to their role's home page
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
