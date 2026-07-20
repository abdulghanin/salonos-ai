<?php

use App\Http\Middleware\SetPermissionsTeamId;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Runs on every web request after auth is resolved, so that Spatie's
        // team context (company scoping for roles/permissions) is always
        // correct before any @can / permission-gate check happens.
        $middleware->web(append: [
            SetPermissionsTeamId::class,
        ]);

        $middleware->alias([
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        // Keeps every active recurring series generated ~8 weeks ahead.
        // Requires the standard Laravel scheduler cron entry on the server:
        // * * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1
        $schedule->command('appointments:extend-series')->weekly()->mondays()->at('01:00');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
