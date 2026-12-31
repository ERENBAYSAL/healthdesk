<?php

use App\Http\Middleware\ActiveProfile;
use App\Http\Middleware\EnsureAppointmentAcceptsRecords;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ShareNotificationCount;
use App\Support\ErrorTracker;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'role' => EnsureUserHasRole::class,
            'appointment.records' => EnsureAppointmentAcceptsRecords::class,
        ]);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [
            SetLocale::class,
            ActiveProfile::class,
            ShareNotificationCount::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kart numarasi ve CVV, dogrulama hatasinda bile oturuma yazilmaz.
        $exceptions->dontFlash(['card_number', 'cvv']);
        $exceptions->report(fn (Throwable $error) => ErrorTracker::record($error));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('assistant') || $request->is('live'),
        );
    })->create();
