<?php

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Modules\Shared\Http\Middleware\EndSessionAfterPasswordChange;
use Modules\Shared\Http\Middleware\SecurityHeaders;
use Modules\Vendor\Http\Middleware\EnsureAgentApproved;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EndSessionAfterPasswordChange::class], prepend: [SecurityHeaders::class]);

        // Must run before the login check, or a request could pass it and then lose its user.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EndSessionAfterPasswordChange::class);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'auth' => Authenticate::class,
            'permission' => PermissionMiddleware::class,
            'agent.approved' => EnsureAgentApproved::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('admin*')) {
                return redirect()->route('admin.login');
            }
            if ($request->is('vendor*')) {
                return redirect()->route('vendor.login');
            }

            return redirect()->route('agent.login');
        });
    })
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('bookings:send-driver-details')->everyFiveMinutes();
        $schedule->command('custom-packages:prune')->daily();
    })->create();
