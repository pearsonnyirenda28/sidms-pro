<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/*
|--------------------------------------------------------------------------
| SIDMS-PRO v2 — Application Bootstrap
|--------------------------------------------------------------------------
| NOTE: public/index.php calls this file directly (Laravel 11 style), so
| THIS file is the single source of truth for middleware/routing — the
| legacy app/Http/Kernel.php class is NOT loaded by the framework and is
| kept only for reference. Every middleware group/alias the app actually
| needs (HandleInertiaRequests, SessionSecurityMiddleware, custom RBAC
| aliases, etc.) MUST be registered here or it silently never runs.
*/

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/web.php',
            __DIR__.'/../routes/enterprise.php',
        ],
        api:      __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        // ── Web middleware group ────────────────────────────────────────
        // Order matters: Inertia shared-prop middleware should run after
        // session/auth are resolved (Laravel's built-in 'web' group already
        // runs StartSession before appended middleware), then our security
        // headers and session-integrity check run last so they see the
        // final authenticated user.
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\SecurityHeadersMiddleware::class,   // CIA Triad headers
            \App\Http\Middleware\SessionSecurityMiddleware::class,   // hijack detection
        ]);

        // ── API middleware group ────────────────────────────────────────
        $middleware->api(append: [
            \App\Http\Middleware\SecurityHeadersMiddleware::class,
        ]);

        // ── Middleware aliases ───────────────────────────────────────────
        $middleware->alias([
            'role'         => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'   => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_perm' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,

            // Custom SIDMS-PRO RBAC / CIA middleware
            'super.user'   => \App\Http\Middleware\SuperUserMiddleware::class,
            'department'   => \App\Http\Middleware\DepartmentMiddleware::class,
            'admin'        => \App\Http\Middleware\AdminMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
