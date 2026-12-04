<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Cita;
use App\Models\OrdenReparacion;
use App\Models\Usuario;
use Illuminate\Validation\Rule;

/**
 * Controlador con endpoints de sesión compartidos por clientes y admins.
 *
 * Endpoints:
 *  - GET  /api/auth/me      -> devuelve el usuario autenticado (sea cliente o admin) para que el frontend 
 *                              sepa quién hay logueado y cómo mostrar la UI.
 *  - POST /api/auth/logout  -> cierra la sesión activa.
 *
 * Como hay dos guards, este controlador comprueba ambos en el método me.
 */

class AuthController extends Controller
{
    /**
    * Devuelve el usuario autenticado.
    *
    * Comprueba el guard 'web' (clientes). Si hay sesión, devuelve el usuario con tipo 'cliente'. 
    *
    * @return \Illuminate\Http\JsonResponse  Usuario y tipo, o error.
    */

    public function me()
    {
        if ($usuario = Auth::guard('web')->user()) {
            return response()->json(['tipo' => 'cliente', 'usuario' => $usuario]);
        }

        return response()->json(['mensaje' => 'No autenticado'], 401);
    }

    /**
    * Cierra la sesión activa (cliente o admin).
    *
    * @param  Request  $request     Petición entrante (se usa para invalidar la sesión).
    * @return \Illuminate\Http\JsonResponse        Mensaje de confirmación.
    */

    public function logout(Request $request)
    {
        // Cierra la sesión en ambos guards. 
        // Auth::logout() sin argumentos usa el guard por defecto; por eso especificamos el guard.
        Auth::guard('web')->logout();
        Auth::guard('admin')->logout();

        // Invalida la sesión en el servidor y regenera el token CSRF.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['mensaje' => 'Sesión cerrada']);
    }

    /**
    * El cliente elimina su propia cuenta.
    *
    * Endpoint: DELETE /api/auth/cuenta
    *
    * Flujo:
    *  1. Cancela todas las citas activas del cliente (las que no están canceladas ni completadas).
    *  2. Borra las órdenes de reparación asociadas a las citas del cliente.
    *  3. Borra al usuario. La BBDD borra sus vehículos con ON DELETE CASCADE y SET NULL sobre las citas 
    * (que ya están canceladas), conservándolas como anónima.
    *  4. Cierra la sesión.
    *
    * @param  Request  $request  Petición entrante.
    * @return \Illuminate\Http\JsonResponse  Mensaje de confirmación.
    */

    public function eliminarCuenta(Request $request)
    {
        $usuario = Auth::guard('web')->user();

        if (! $usuario) {
            return response()->json(['mensaje' => 'No autenticado como cliente'], 401);
        }

        $dni = $usuario->dni;

        // Paso 1: cancelar citas activas.
        Cita::where('dni_usuario', $dni)
            ->whereNotIn('estado', ['CANCELADA', 'COMPLETADA'])
            ->update(['estado' => 'CANCELADA']);

        // Paso 2: borrar órdenes asociadas a cualquier cita del cliente.
        // whereHas('cita', ...) filtra las órdenes cuya cita pertenece a este cliente.
        OrdenReparacion::whereHas('cita', function ($q) use ($dni) {
            $q->where('dni_usuario', $dni);
        })->delete();

        // Paso 3: cerrar la sesión antes de borrar al usuario.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Paso 4: borrar al usuario. La BBDD hace CASCADE sobre vehículos y SET NULL sobre citas.
        Usuario::where('dni', $dni)->delete();

        return response()->json(['mensaje' => 'Cuenta eliminada correctamente']);
    }

    /**
    * Devuelve el admin autenticado, sin importar si hay también un cliente logueado.
    *
    * Es necesario porque el panel del taller necesita saber si el admin  tiene sesión activa incluso si un cliente 
    * también la tiene (ambos guards pueden coexistir en la misma sesión).
    *
    * @return \Illuminate\Http\JsonResponse  Admin, o error.
    */
    public function meAdmin()
    {
        if ($admin = Auth::guard('admin')->user()) {
            return response()->json(['tipo' => 'admin', 'usuario' => $admin]);
        }

        return response()->json(['mensaje' => 'No autenticado'], 401);
    }

    /**
    * El cliente actualiza sus datos de perfil.
    *
    * Endpoint: PUT /api/auth/perfil
    *
    * Permite cambiar dni, nombre, email y teléfono.
    */

    public function actualizarPerfil(Request $request)
    {
        $usuario = Auth::guard('web')->user();

        $datos = $request->validate([
            'dni' => ['required', 'string', 'size:9', Rule::unique('usuarios', 'dni')->ignore($usuario->dni, 'dni')],
            'nombre' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:50', Rule::unique('usuarios', 'email')->ignore($usuario->dni, 'dni')],
            'telefono' => ['required', 'string', 'size:9'],
        ], [
            'dni.unique' => 'Ya existe un usuario con ese DNI.',
            'email.unique' => 'Ya existe un usuario con ese email.',
            'dni.size' => 'El DNI debe tener 9 caracteres.',
            'telefono.size' => 'El teléfono debe tener 9 dígitos.',
        ]);

        Usuario::where('dni', $usuario->dni)->update([
            'dni' => strtoupper($datos['dni']),
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'telefono' => $datos['telefono'] ?? null,
        ]);

        return response()->json($usuario);
    }
}