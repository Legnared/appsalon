<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\ResolveTenant::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            if ($request->hasSession() && $request->is('cita', 'cita/*')) {
                $request->session()->flash(
                    'aviso_reserva',
                    'Inicia sesión o regístrate primero para reservar tu cita.'
                );
            }

            $tenant = app(\App\Services\TenantContext::class)->current();

            if ($tenant && ! app(\App\Services\TenantContext::class)->isMasterPortal() && $tenant->cmsActivo()) {
                return '/login';
            }

            return '/';
        });

        $middleware->validateCsrfTokens(except: [
            'api/webhooks/pagos/*',
        ]);

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'staff' => \App\Http\Middleware\EnsureUserIsStaff::class,
            'bitacora_admin' => \App\Http\Middleware\EnsureUserCanViewBitacora::class,
            'feature' => \App\Http\Middleware\EnsureFeatureEnabled::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
