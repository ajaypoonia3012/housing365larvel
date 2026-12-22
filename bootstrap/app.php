<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/web.php',
            __DIR__.'/../routes/website.php',
            __DIR__.'/../routes/crm.php',
            __DIR__.'/../routes/portal.php',
            __DIR__.'/../routes/webhooks.php',
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Website/Console/Commands',
        __DIR__.'/../app/Website/Ddf/Console/Commands',
        __DIR__.'/../app/Crm/Leasing/Console/Commands',
        __DIR__.'/../app/Crm/Accounting/Console/Commands',
        __DIR__.'/../app/Crm/Mailbox/Console/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Core\Middleware\SecurityHeadersMiddleware::class);
        $middleware->prependToPriorityList(
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \App\Core\Access\EnsureActiveStaffAccess::class,
        );
        $middleware->validateCsrfTokens(except: [
            'webhooks/stripe',
            'webhooks/esign',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
