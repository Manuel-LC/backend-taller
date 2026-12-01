<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehiculo;

/**
* Controlador del panel de administrador para consultar vehículos.
*
* Endpoints (/api/admin/vehiculos, protegido con auth:admin):
*  - GET /admin/vehiculos             -> lista todos los vehículos.
*  - GET /admin/vehiculos/{matricula} -> datos de cualquier vehículo.
*
* El admin no puede crear, modificar ni eliminar vehículos. Esas
* operaciones las realiza el cliente desde su zona. El admin solo
* consulta el listado completo de vehículos del taller para gestionar citas y reparaciones.
*/

class VehiculoController extends Controller
{
    /**
    * Lista todos los vehículos junto con su dueño.
    *
    * with('usuario') hace un eager loading: carga el usuario asociado
    * en la misma consulta JOIN, evitando tener que hacer una
    * consulta aparte por cada vehículo.
    *
    * @return \Illuminate\Http\JsonResponse  Colección de vehículos con usuario.
    */

    public function index()
    {
        $vehiculos = Vehiculo::with('usuario')->get();

        return response()->json($vehiculos);
    }

    /**
     * Devuelve los datos de cualquier vehículo.
     *
     * A diferencia del VehiculoController del cliente, aquí no se
     * comprueba a quien pertenece el vehículo. El admin puede ver cualquiera.
     *
     * @param  string  $matricula   Matrícula del vehículo.
     * @return \Illuminate\Http\JsonResponse        Vehículo con usuario, o error.
     */

    public function show(string $matricula)
    {
        $vehiculo = Vehiculo::with('usuario')->where('matricula', $matricula)->first();

        if (! $vehiculo) {
            return response()->json(['mensaje' => 'Vehículo no encontrado'], 404);
        }

        return response()->json($vehiculo);
    }
}