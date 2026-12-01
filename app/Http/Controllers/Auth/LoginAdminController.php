<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
* Controlador que inicia sesión en el panel de administrador.
*
* Endpoint: POST /api/auth/login/admin
*
* Igual que LoginClienteController, pero autentica con el guard 'admin' y la
* tabla 'login_admin'. Recibe username + password.
*/

class LoginAdminController extends Controller
{
    /**
    * Procesa el login del panel.
    *
    * Misma estructura que el login de cliente, solo cambia:
    *  - El guard 'admin' en vez de 'web'.
    *  - El campo de credenciales ('username' en vez de 'email').
    *
    * @param  Request  $request     Petición con username y password.
    * @return \Illuminate\Http\JsonResponse        Usuario admin autenticado, o error.
    */

    public function __invoke(Request $request)
    {
        $credenciales = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Intentamos autenticar con el guard 'admin', que usa la tabla login_admin
        if (! Auth::guard('admin')->attempt($credenciales)) {
            return response()->json(['mensaje' => 'Credenciales inválidas'], 401);
        }

        // Regeneramos la sesión para fijar un ID nuevo y prevenir accesos no autorizados.
        $request->session()->regenerate();

        return response()->json(Auth::guard('admin')->user());
    }
}