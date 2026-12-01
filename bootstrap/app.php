<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

/**
* Bootstrap de la aplicación.
*
* Aquí se configuran tres cosas fundamentales:
*  - Los middleware que se aplican a toda petición HTTP.
*  - Los alias de middleware, para usarlos en routes/api.php con nombres
*    cortos (por ejemplo, 'auth.admin' en vez del nombre largo de la clase).
*  - Las excepciones y comandos register/route.
*/

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware) {
        /*
        | statefulApi() activa el middleware de Laravel Sanctum.
        | Sin esto, las rutas API no mantendrían sesión entre peticiones.
        |
        | Es la pieza que permite que las cookies de sesión funcionen en la API REST.
        */
        $middleware->statefulApi();

        /*
        | Alias del middleware. Permite usar 'auth.admin' como nombre corto
        | en routes/api.php en vez de escribir el nombre completo de la clase.
        |
        | El middleware AuthenticateAdmin comprueba que la petición tenga
        | sesión válida en el guard 'admin'; si no, devuelve error.
        */
        $middleware->alias([
            'auth.admin' => App\Http\Middleware\AuthenticateAdmin::class,
        ]);

        // BORRA ESTO CUANDO TERMINES DE TESTEAR
        $middleware->validateCsrfTokens(except: [
            '*',
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
