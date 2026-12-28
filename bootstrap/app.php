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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'superadmin' => \App\Http\Middleware\EsSuperadmin::class,
            'admin' => \App\Http\Middleware\IsAdmin::class,
            'personal' => \App\Http\Middleware\isPersonal::class,
            'licenciada' => \App\Http\Middleware\Licenciada::class,
            'zona' => \App\Http\Middleware\PerteneceAZona::class,
        ]);

        // Cambiar la contraseña cierra las demás sesiones.
        $middleware->authenticateSessions();
        $middleware->web(append: [
            \App\Http\Middleware\OrganizacionActiva::class,
            \App\Http\Middleware\DatosCompletos::class,
            \App\Http\Middleware\SoloLectura::class,
        ]);

        // Confiar en el proxy de Render / Cloudflare para detectar HTTPS
        // a través del header X-Forwarded-Proto.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
