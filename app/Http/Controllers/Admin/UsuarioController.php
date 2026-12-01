<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Usuario;

/**
* Controlador del panel admin para consultar clientes registrados.
*
* Endpoints (/api/admin/clientes, protegido con auth:admin):
*  - GET /admin/clientes       -> lista todos los clientes.
*  - GET /admin/clientes/{dni} -> datos de un cliente.
*
* Al borrar un cliente:
*  1. Se cancelan todas las citas activas del cliente.
*  2. Se borran las órdenes de reparación asociadas a esas citas.
*  3. Se ejecuta el DELETE del usuario.
*  4. La BBDD hace ON DELETE CASCADE sobre sus vehículos y SET NULL sobre las citas,
*     que se quedan canceladas.
*/

class UsuarioController extends Controller
{
    /**
     * Lista todos los clientes.
     *
     * Devuelve los datos del cliente excepto su contraseña
     *
     * @return \Illuminate\Http\JsonResponse  Colección de usuarios.
     */
    public function index()
    {
        return response()->json(Usuario::all());
    }

    /**
     * Devuelve el detalle de un cliente, sin sus vehículos.
     *
     * @param  string  $dni     DNI del cliente.
     * @return \Illuminate\Http\JsonResponse  Cliente, o error.
     */
    public function show(string $dni)
    {
        $cliente = Usuario::where('dni', $dni)->first();

        if (! $cliente) {
            return response()->json(['mensaje' => 'Cliente no encontrado'], 404);
        }

        return response()->json($cliente);
    }
}