<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
* Middleware que protege rutas del panel de administrador.
*
* Comprueba que la petición tenga sesión válida en el guard 'admin'.
* Si no la tiene, devuelve error. Si la tiene, deja pasar.
*
* Se aplica como middleware de ruta, con el alias 'auth.admin' definido
* en bootstrap/app.php. En routes/api.php se usa así:
*
*      Route::middleware('auth:admin')->prefix('admin')->group(...)
*
* Diferencia con el middleware 'auth' estándar de Laravel:
*  - 'auth' protege con el guard por defecto ('web' = clientes).
*  - 'auth:admin' protege con el guard 'admin' = panel.
*
* Por eso definimos un middleware propio: para tener un nombre corto y
* legible, y porque en el futuro podría tener lógica extra (logs, etc.).
*/

class AuthenticateAdmin
{
    /**
    * Maneja la petición entrante.
    *
    * @param  Request  $request  Petición HTTP entrante.
    * @param  Closure  $next     Siguiente middleware en la cadena.
    * @return Response           Respuesta HTTP (la del controlador si pasa,
    *                             o error si no está autenticado).
    */
    
    public function handle(Request $request, Closure $next): Response
    {
        // Auth::guard('admin')->check() devuelve true si hay sesión admin.
        if (! Auth::guard('admin')->check()) {
            return response()->json(['mensaje' => 'No autorizado'], 401);
        }

        return $next($request);
    }
}