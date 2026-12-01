<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Vehiculo;
use App\Services\DisponibilidadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
* Controlador del cliente para gestionar sus citas.
*
* Endpoints (/api/citas, protegido con auth:web):
*  - GET    /citas                       -> lista las citas del cliente.
*  - GET    /citas/disponibilidad        -> slots libres para una fecha.
*  - GET    /citas/{id}                  -> detalle de una cita.
*  - POST   /citas                       -> crea una cita nueva.
*  - DELETE /citas/{id}                  -> cancela una cita
*
* En show y destroy se comprueba que la cita pertenece al cliente logueado. 
* En store se comprueba que el vehículo elegido pertenece al cliente. 
* Esto impide que un cliente reserve citas para el vehículo de otro.
*
* El cliente no puede modificar la fecha/hora de una cita una vez creada.
* Si se equivoca, debe cancelar y volver a pedir.
*/

class CitaController extends Controller
{
    /**
    * Constructor: inyecta el servicio de disponibilidad.
    */

    public function __construct(
        private DisponibilidadService $disponibilidad
    ) {}

    /**
    * Lista las citas del cliente autenticado, ordenadas por fecha.
    *
    * Solo devuelve las citas cuyo dni_usuario coincide con el del cliente logueado.
    *
    * @param  Request  $request     Petición HTTP (se usa para obtener el usuario autenticado).
    * @return \Illuminate\Http\JsonResponse  Colección de citas.
    */

    public function index(Request $request)
    {
        $dni = Auth::guard('web')->user()->dni;

        // with('vehiculo', 'servicio') hace eager loading para cargar el
        // vehículo y el servicio de cada cita en la misma consulta en vez de hacer una aparte por cada cita.
        $citas = Cita::with(['vehiculo', 'servicio'])
            ->where('dni_usuario', $dni)
            ->orderBy('fecha_hora', 'desc')
            ->get();

        return response()->json($citas);
    }

    /**
    * Devuelve los slots disponibles para una fecha concreta.
    *
    * Recibe fecha y servicio_id por query string. La fecha se usa para calcular los slots libres. 
    * El servicio_id se recibe por compatibilidad con el flujo del frontend (vehiculo -> servicio
    * -> fecha -> hora) pero no interviene en el cálculo.
    *
    * @param  Request  $request     Petición con 'fecha' y 'servicio_id'.
    * @return \Illuminate\Http\JsonResponse  Array de horas en 'H:i'.
    */

    public function disponibilidad(Request $request)
    {
        $datos = $request->validate([
            'fecha' => ['required', 'date', 'after_or_equal:today'],
            'servicio_id' => ['required', 'integer', 'exists:servicios,id'],
        ]);

        $slots = $this->disponibilidad->obtenerSlotsDisponibles($datos['fecha']);

        return response()->json(['fecha' => $datos['fecha'], 'slots' => $slots]);
    }

    /**
    * Devuelve los datos de una cita del cliente.
    *
    * Si la cita no existe, o existe pero no es del cliente logueado, devuelve error. 
    *
    * @param  int  $id  Identificador de la cita.
    * @return \Illuminate\Http\JsonResponse  Cita con relaciones, o error.
    */

    public function show(int $id)
    {
        $cita = Cita::with(['vehiculo', 'servicio'])->find($id);

        if (! $cita) {
            return response()->json(['mensaje' => 'Cita no encontrada'], 404);
        }

        // Comprobación de propiedad.
        if ($cita->dni_usuario !== Auth::guard('web')->user()->dni) {
            return response()->json(['mensaje' => 'No autorizado'], 403);
        }

        return response()->json($cita);
    }

    /**
    * Crea una cita nueva para el cliente autenticado.
    *
    * Flujo:
    *  1. Valida los datos (vehículo, servicio, fecha_hora, comentario).
    *  2. Comprueba que el vehículo pertenece al cliente logueado.
    *  3. Revalida la disponibilidad del slot llamando al servicio.
    *     Si el slot ya está ocupado (porque otro cliente lo cogió entre
    *     el GET /disponibilidad y este POST), devuelve error.
    *  4. Crea la cita en estado PENDIENTE.
    *
    * @param  Request  $request     Datos de la cita.
    * @return \Illuminate\Http\JsonResponse  Cita creada, o error.
    */

    public function store(Request $request)
    {
        $datos = $request->validate([
            'matricula_vehiculo' => ['required', 'string', 'exists:vehiculos,matricula'],
            'servicio_id' => ['required', 'integer', 'exists:servicios,id'],
            'fecha_hora' => ['required', 'date'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ]);

        $dni = Auth::guard('web')->user()->dni;

        // El cliente solo puede pedir cita para un vehículo suyo. 
        // Si la matrícula existe pero no es del cliente logueado, error.
        $vehiculo = Vehiculo::where('matricula', $datos['matricula_vehiculo'])->first();
        if (! $vehiculo || $vehiculo->usuario_dni !== $dni) {
            return response()->json([
                'mensaje' => 'El vehículo no pertenece al cliente autenticado.',
            ], 403);
        }

        // Si otro cliente acaba de coger este slot, esSlotDisponible devuelve false y devolvemos error.
        if (! $this->disponibilidad->esSlotDisponible($datos['fecha_hora'])) {
            return response()->json([
                'mensaje' => 'El slot seleccionado ya no está disponible. '
                           . 'Por favor, consulta de nuevo la disponibilidad.',
            ], 409);
        }

        // Creamos la cita en estado PENDIENTE. El admin la confirmará o cancelará desde el panel. 
        // El nif_mecanico queda a NULL hasta que se confirme (entonces el admin lo asigna).
        $cita = Cita::create([
            'dni_usuario' => $dni,
            'matricula_vehiculo' => $datos['matricula_vehiculo'],
            'servicio_id' => $datos['servicio_id'],
            'nif_mecanico' => null,
            'fecha_hora' => $datos['fecha_hora'],
            'estado' => 'PENDIENTE',
            'comentario' => $datos['comentario'] ?? null,
        ]);

        // Recargamos la cita con sus relaciones para devolverla completa.
        $cita->load(['vehiculo', 'servicio']);

        return response()->json($cita, 201);
    }

    /**
    * Cancela una cita del cliente.
    *
    * El cliente solo puede cancelar citas en estado PENDIENTE o CONFIRMADA. 
    * Si la cita está EN_CURSO o COMPLETADA, no se puede cancelar. 
    *
    * No hay método destroy: la cita pasa a estado CANCELADA, conservándose.
    *
    * @param  int  $id   Identificador de la cita a cancelar.
    * @return \Illuminate\Http\JsonResponse  Cita actualizada, o error.
    */

    public function cancelar(int $id)
    {
        $cita = Cita::find($id);

        if (! $cita) {
            return response()->json(['mensaje' => 'Cita no encontrada'], 404);
        }

        // Comprobación de propiedad.
        if ($cita->dni_usuario !== Auth::guard('web')->user()->dni) {
            return response()->json(['mensaje' => 'No autorizado'], 403);
        }

        // Regla de negocio: solo se puede cancelar si está PENDIENTE o
        // CONFIRMADA. Si ya está EN_CURSO o COMPLETADA, el coche ya
        // está en el taller y no se puede cancelar.
        if (! in_array($cita->estado, ['PENDIENTE', 'CONFIRMADA'])) {
            return response()->json([
                'mensaje' => 'No se puede cancelar una cita que ya está en curso o completada.',
            ], 409);
        }

        // Si la cita ya está cancelada, devolvemos la cita sin hacer nada
        if ($cita->estado === 'CANCELADA') {
            return response()->json($cita);
        }

        $cita->update(['estado' => 'CANCELADA']);

        return response()->json($cita->fresh());
    }
}