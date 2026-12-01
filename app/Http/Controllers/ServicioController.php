<?php

namespace App\Http\Controllers;

use App\Models\Servicio;

/**
* Controlador de consulta del catálogo de servicios.
*
* Endpoints (/api/servicios, protegido con auth:web):
*  - GET /servicios       -> lista todos los servicios.
*  - GET /servicios/{id}  -> detalles de un servicio.
*/

class ServicioController extends Controller
{
    /**
    * Lista todos los servicios del catálogo.
    *
    * El frontend usará este endpoint para poblar el desplegable de
    * servicios en el formulario de solicitud de cita.
    *
    * @return \Illuminate\Http\JsonResponse  Colección de servicios.
    */

    public function index()
    {
        $servicios = Servicio::all();

        return response()->json($servicios);
    }

    /**
    * Devuelve el detalle de un servicio por su id.
    *
    * @param  int  $id  Identificador del servicio.
    * @return \Illuminate\Http\JsonResponse   Servicio, o error.
    */
    
    public function show(int $id)
    {
        $servicio = Servicio::find($id);

        if (! $servicio) {
            return response()->json(['mensaje' => 'Servicio no encontrado'], 404);
        }

        return response()->json($servicio);
    }
}