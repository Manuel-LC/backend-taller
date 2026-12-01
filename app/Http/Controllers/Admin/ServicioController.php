<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Servicio;
use Illuminate\Http\Request;

/**
* Controlador del PANEL para el CRUD completo de servicios.
*
* Endpoints (/api/admin/servicios, protegido con auth:admin):
*  - GET    /admin/servicios       -> lista todos los servicios.
*  - GET    /admin/servicios/{id}  -> datos de un servicio.
*  - POST   /admin/servicios       -> crea un servicio.
*  - PUT    /admin/servicios/{id}  -> actualiza un servicio.
*  - DELETE /admin/servicios/{id}  -> elimina un servicio (si no tiene citas).
*/

class ServicioController extends Controller
{
    /**
    * Lista todos los servicios del catálogo.
    *
    * @return \Illuminate\Http\JsonResponse  Colección de servicios.
    */

    public function index()
    {
        return response()->json(Servicio::all());
    }

    /**
    * Devuelve el detalle de un servicio.
    *
    * @param  int  $id      Identificador del servicio.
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

    /**
    * Crea un nuevo servicio en el catálogo.
    *
    * @param  Request  $request     Datos del servicio a crear.
    * @return \Illuminate\Http\JsonResponse        Servicio creado.
    */

    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'precio' => ['required', 'numeric', 'min:0'],
        ]);

        $servicio = Servicio::create($datos);

        return response()->json($servicio, 201);
    }

    /**
    * Actualiza un servicio existente.
    *
    * @param  Request  $request     Datos a actualizar.
    * @param  int      $id          Identificador del servicio.
    * @return \Illuminate\Http\JsonResponse        Servicio actualizado, o error.
    */

    public function update(Request $request, int $id)
    {
        $servicio = Servicio::find($id);

        if (! $servicio) {
            return response()->json(['mensaje' => 'Servicio no encontrado'], 404);
        }

        $datos = $request->validate([
            'nombre' => ['sometimes', 'string', 'max:100'],
            'precio' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $servicio->update($datos);

        return response()->json($servicio);
    }

    /**
    * Elimina un servicio del catálogo.
    *
    * @param  int  $id      Identificador del servicio a eliminar.
    * @return \Illuminate\Http\JsonResponse        Mensaje de confirmación, o error.
    */

    public function destroy(int $id)
    {
        $servicio = Servicio::find($id);

        if (! $servicio) {
            return response()->json(['mensaje' => 'Servicio no encontrado'], 404);
        }

        // Comprobamos si hay citas no canceladas asociadas a este servicio.
        // Si las hay, no se puede borrar.
        $citasActivas = \App\Models\Cita::where('servicio_id', $id)
            ->whereNotIn('estado', ['CANCELADA'])
            ->exists();

        if ($citasActivas) {
            return response()->json([
                'mensaje' => 'No se puede eliminar el servicio porque tiene citas activas asociadas.',
            ], 409);
        }

        // Si solo hay citas canceladas (o ninguna), se puede borrar.
        // Las citas canceladas quedan con servicio_id = NULL.
        $servicio->delete();

        return response()->json(['mensaje' => 'Servicio eliminado']);
    }
}