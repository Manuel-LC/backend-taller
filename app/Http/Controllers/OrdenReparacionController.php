<?php

namespace App\Http\Controllers;

use App\Models\OrdenReparacion;
use App\Models\Vehiculo;
use Illuminate\Support\Facades\Auth;

/**
* Controlador del cliente para consultar sus reparaciones.
*
* Endpoints (/api/reparaciones, protegido con auth:web):
*  - GET /reparaciones                         -> lista reparaciones.
*  - GET /reparaciones/{codigo}                -> datos de una reparación
*  - GET /reparaciones/vehiculo/{matricula}    -> historial de un vehículo.
*
* Las reparaciones las crea el admin desde el panel cuando el coche entra al taller.
* El cliente solo consulta el estado actual e historial.
*/

class OrdenReparacionController extends Controller
{
    /**
    * Lista las reparaciones del cliente autenticado.
    *
    * Para obtener las reparaciones del cliente, buscamos todas las
    * órdenes cuya cita tenga como dni_usuario al cliente logueado.
    * Esto se hace con whereHas, que filtra el modelo principal en
    * función de una condición sobre una relación.
    *
    * @return \Illuminate\Http\JsonResponse  Colección de reparaciones.
    */

    public function index()
    {
        $dni = Auth::guard('web')->user()->dni;

        // with('cita.vehiculo', 'cita.servicio', 'mecanico') carga la cita, y dentro de la cita, el vehículo, el servicio y mecánico asignado. 
        $reparaciones = OrdenReparacion::with(['cita.vehiculo', 'cita.servicio', 'mecanico'])
            ->whereHas('cita', function ($q) use ($dni) {
                $q->where('dni_usuario', $dni);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($reparaciones);
    }

    /**
    * Devuelve los datos de una reparación del cliente.
    *
    * @param  string  $codigo    Código de la orden
    * @return \Illuminate\Http\JsonResponse        Reparación con relaciones, o error.
    */

    public function show(string $codigo)
    {
        $reparacion = OrdenReparacion::with(['cita.vehiculo', 'cita.servicio', 'mecanico'])
            ->where('codigo', $codigo)
            ->first();

        if (! $reparacion) {
            return response()->json(['mensaje' => 'Reparación no encontrada'], 404);
        }

        $dniCliente = Auth::guard('web')->user()->dni;
        if ($reparacion->cita->dni_usuario !== $dniCliente) {
            return response()->json(['mensaje' => 'No autorizado'], 403);
        }

        return response()->json($reparacion);
    }

    /**
    * Devuelve el historial de reparaciones de un vehículo del cliente.
    *
    * El cliente pasa la matrícula de uno de sus vehículos y obtiene todas las reparaciones 
    * que se le han hecho a lo largo del tiempo, ordenadas por fecha de creación descendente (más recientes primero).
    *
    * @param  string  $matricula    Matrícula del vehículo.
    * @return \Illuminate\Http\JsonResponse        Colección de reparaciones.
    */

    public function historialVehiculo(string $matricula)
    {
        $vehiculo = Vehiculo::where('matricula', $matricula)->first();

        if (! $vehiculo) {
            return response()->json(['mensaje' => 'Vehículo no encontrado'], 404);
        }

        if ($vehiculo->usuario_dni !== Auth::guard('web')->user()->dni) {
            return response()->json(['mensaje' => 'No autorizado'], 403);
        }

        // Buscamos todas las órdenes cuya cita tenga como vehículo este.
        // Filtra ordenes_reparacion por la cita, y esta, por la matrícula del vehículo.
        $reparaciones = OrdenReparacion::with(['cita.servicio', 'mecanico'])
            ->whereHas('cita', function ($q) use ($matricula) {
                $q->where('matricula_vehiculo', $matricula);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($reparaciones);
    }
}