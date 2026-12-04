<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\OrdenReparacion;
use App\Services\CodigoOrdenService;
use Illuminate\Http\Request;

/**
* Controlador del panel de adminisstrador para gestionar las órdenes de reparación.
*
* Endpoints (/api/admin/reparaciones, protegido con auth:admin):
*  - GET    /reparaciones                  -> lista todas las reparaciones.
*  - GET    /reparaciones/{codigo}         -> datos de cualquier reparación.
*  - POST   /reparaciones                  -> crea una orden desde una cita.
*  - PATCH  /reparaciones/{codigo}/estado  -> cambia el estado.
*
* Reglas de negocio:
*  - Una orden de reparación nace siempre de una cita confirmada.
*  - Una cita solo puede tener una orden de reparación.
*  - El mecánico responsable se asigna al crear la orden y es obligatorio.
*  - El cliente no crea reparaciones, las crea el admin.
*
* Estados de una orden de reparación:
*   RECIBIDO -> REPARANDO -> LISTO
*/

class OrdenReparacionController extends Controller
{
    /**
    * Constructor que inyecta el servicio de generación de código.
    */
    public function __construct(
        private CodigoOrdenService $codigoService
    ) {}

    /**
    * Lista todas las reparaciones con filtros por estado.
    *
    * @param  Request  $request     Petición.
    * @return \Illuminate\Http\JsonResponse      Colección de reparaciones.
    */
    
    public function index(Request $request)
    {
        $query = OrdenReparacion::with(['cita.usuario', 'cita.vehiculo', 'cita.servicio', 'mecanico']);

        if ($request->has('estado')) {
            $query->where('estado', $request->estado);
        }

        // Ordenadas por las más recientes primero.
        $reparaciones = $query->orderBy('created_at', 'desc')->get();

        return response()->json($reparaciones);
    }

    /**
    * Devuelve los datos de cualquier reparación.
    *
    * @param  string  $codigo       Código de la orden (ej. 'OR-A4F9B2').
    * @return \Illuminate\Http\JsonResponse        Reparación con relaciones, o error.
    */

    public function show(string $codigo)
    {
        $reparacion = OrdenReparacion::with(['cita.usuario', 'cita.vehiculo', 'cita.servicio', 'mecanico'])
            ->where('codigo', $codigo)
            ->first();

        if (! $reparacion) {
            return response()->json(['mensaje' => 'Reparación no encontrada'], 404);
        }

        return response()->json($reparacion);
    }

    /**
    * Crea una orden de reparación a partir de una cita.
    *
    * Flujo:
    *  1. Valida los datos (cita_id y descripción).
    *  2. Comprueba que la cita existe y está en un estado válido (confirmada o en curso).
    *  3. Comprueba que la cita no tenga ya una orden asociada.
    *  4. Genera un código único de orden con CodigoOrdenService.
    *  5. Crea la orden en estado 'RECIBIDO', con su mecánico asignado.
    *
    * @param  Request  $request   Datos: { cita_id, descripcion }.
    * @return \Illuminate\Http\JsonResponse   Reparación creada, o error.
    */

    public function store(Request $request)
    {
        $datos = $request->validate([
            'cita_id' => ['required', 'integer', 'exists:citas,id'],
            'nif_mecanico' => ['required', 'string', 'size:9', 'exists:mecanicos,nif'],
            'descripcion' => ['required', 'string', 'max:1000'],
        ]);

        // Buscamos la cita
        $cita = Cita::find($datos['cita_id']);

        if (! $cita) {
            return response()->json(['mensaje' => 'Cita no encontrada'], 404);
        }

        // La cita debe estar en 'confirmada' o 'en curso' para poder crear una orden de reparación. 
        if (! in_array($cita->estado, ['CONFIRMADA', 'EN_CURSO'])) {
            return response()->json([
                'mensaje' => 'La cita debe estar confirmada o en curso para crear una orden de reparación.',
                'estado_actual' => $cita->estado,
            ], 409);
        }

        // Comprobación de que la cita no tiene ya una orden asociada.
        if ($cita->ordenReparacion) {
            return response()->json([
                'mensaje' => 'Esta cita ya tiene una orden de reparación asociada.',
                'codigo_orden' => $cita->ordenReparacion->codigo,
            ], 409);
        }

        // Generamos un código único para la orden.
        $codigo = $this->codigoService->generar();

        $reparacion = OrdenReparacion::create([
            'codigo' => $codigo,
            'cita_id' => $cita->id,
            'nif_mecanico' => $datos['nif_mecanico'],
            'descripcion' => $datos['descripcion'],
            'estado' => 'RECIBIDO',
        ]);

        // Recargamos la orden con todas sus relaciones para devolverla.
        $reparacion->load(['cita.usuario', 'cita.vehiculo', 'cita.servicio', 'mecanico']);

        return response()->json($reparacion, 201);
    }

    /**
    * Cambia el estado de una orden de reparación.
    *
    * Endpoint: PATCH /api/admin/reparaciones/{codigo}/estado
    *
    * Valida que la transición sea permitida en esTransicionValida().
    *
    * Estados posibles: RECIBIDO, REPARANDO, LISTO.
    *
    * @param  Request  $request  Petición con el nuevo estado.
    * @param  string   $codigo   Código de la orden.
    * @return \Illuminate\Http\JsonResponse  Reparación actualizada, o error.
    */

    public function cambiarEstado(Request $request, string $codigo)
    {
        $reparacion = OrdenReparacion::where('codigo', $codigo)->first();

        if (! $reparacion) {
            return response()->json(['mensaje' => 'Reparación no encontrada'], 404);
        }

        $datos = $request->validate([
            'estado' => ['required', 'in:RECIBIDO,REPARANDO,LISTO'],
        ]);

        $nuevoEstado = $datos['estado'];

        if ($reparacion->estado === $nuevoEstado) {
            return response()->json($reparacion);
        }

        // Validación de transición.
        if (! $this->esTransicionValida($reparacion->estado, $nuevoEstado)) {
            return response()->json([
                'mensaje' => "No se puede pasar de {$reparacion->estado} a {$nuevoEstado}.",
            ], 409);
        }

        $reparacion->update(['estado' => $nuevoEstado]);

        return response()->json($reparacion->fresh()->load(['cita.usuario', 'cita.vehiculo', 'cita.servicio', 'mecanico']));
    }

    /**
    * Comprueba si una transición de estado es válida.
    *
    * Los estados de la orden de reparación pueden ser los siguientes:
    *
    *   RECIBIDO -> REPARANDO -> LISTO
    *
    * @param  string  $estadoActual   Estado actual de la orden.
    * @param  string  $estadoDestino  Estado al que se quiere transitar.
    * @return bool                    true si la transición es válida.
    */

    private function esTransicionValida(string $estadoActual, string $estadoDestino): bool
    {
        $estados = ['RECIBIDO', 'REPARANDO', 'LISTO'];

        $posActual = array_search($estadoActual, $estados);
        $posDestino = array_search($estadoDestino, $estados);

        // Si alguno de los estados no está en la lista, no es válido.
        if ($posActual === false || $posDestino === false) {
            return false;
        }

        // Solo se puede avanzar: el destino debe ser posterior al actual.
        return $posDestino > $posActual;
    }

    /**
    * Actualiza la descripción de una orden de reparación.
    *
    * Solo permite cambiar la descripción.
    */

    public function update(Request $request, string $codigo)
    {
        $reparacion = OrdenReparacion::where('codigo', $codigo)->first();

        if (! $reparacion) {
            return response()->json(['mensaje' => 'Reparación no encontrada'], 404);
        }

        $datos = $request->validate([
            'descripcion' => ['required', 'string', 'max:500'],
            'nif_mecanico' => ['nullable', 'string', 'size:9', 'exists:mecanicos,nif'],
        ], [
            'descripcion.required' => 'La descripción es obligatoria.',
            'descripcion.max' => 'La descripción no puede superar los 500 caracteres.',
        ]);

        // strip_tags elimina cualquier HTML que el usuario haya escrito.
        // Evita que se guarden etiquetas como <b>, <script>, etc.
        $reparacion->update([
            'descripcion' => strip_tags($datos['descripcion']),
            'nif_mecanico' => $datos['nif_mecanico'] ?? null,
        ]);

        return response()->json($reparacion->load(['cita.usuario', 'cita.vehiculo', 'cita.servicio', 'mecanico']));
    }
}