<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
* Controlador que inicia la sesión de un cliente.
*
* Endpoint: POST /api/auth/login
*
* Recibe email + password, valida las credenciales contra la tabla
* 'usuarios' (por medio del guard 'web'), y si son correctas fija la sesión en
* la cookie del navegador. Si no, devuelve error.
*/

class LoginClienteController extends Controller
{
    /**
    * Procesa el login.
    *
    * Flujo:
    *  1. Valida que vengan email y password.
    *  2. Intenta Auth::guard('web')->attempt([...]). Esto busca en la tabla 'usuarios' 
    *     un registro con ese email y comprueba que la password coincida con el hash (bcrypt).
    *  3. Si las credenciales son válidas, regenera el ID de sesión para prevenir 
    *     "session fixation" (ataque en el que alguien roba un ID de sesión antes del login).
    *  4. Si no son válidas, devuelve error.
    *
    * @param  Request  $request     Petición con email y password.
    * @return \Illuminate\Http\JsonResponse        Usuario autenticado, o error.
    */

    public function __invoke(Request $request)
    {
        $credenciales = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->attempt($credenciales)) {
            return response()->json(['mensaje' => 'Credenciales inválidas'], 401);
        }

        // Regeneramos la sesión para fijar un ID nuevo y prevenir accesos no autorizados.
        $request->session()->regenerate();

        // Devuelve el usuario autenticado (Auth::guard('web')->user()).
        // La password no se incluye porque está en $hidden en el modelo Usuario.
        return response()->json(Auth::guard('web')->user());
    }
}