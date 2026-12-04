<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\OrdenReparacion;
use App\Services\CodigoOrdenService;
use Illuminate\Http\Request;

/**
* Controlador del panel admin para gestionar todas las citas.
*
* Endpoints (/api/admin/citas, protegido con auth:admin):
*  - GET    /admin/citas                       -> lista todas las citas.
*  - GET    /admin/citas/{id}                  -> datos de cualquier cita.
*  - PATCH  /admin/citas/{id}/confirmar        -> confirma una cita pendiente
*  - PATCH  /admin/citas/{id}/iniciar          -> pasa a EN_CURSO y crea la orden de reparación automáticamente.
*  - PATCH  /admin/citas/{id}/completar        -> pasa a COMPLETADA.
*  - PATCH  /admin/citas/{id}/cancelar         -> cancela una cita.
*
* Cambios de estado permitidos:
*
*   PENDIENTE -> confirmar -> CONFIRMADA
*   PENDIENTE -> cancelar -> CANCELADA
*   CONFIRMADA -> iniciar -> EN_CURSO
*   CONFIRMADA ->cancelar -> CANCELADA
*   EN_CURSO -> completar -> COMPLETADA
*
* Estados que no pueden cambiar: COMPLETADA y CANCELADA.
*
*/

class CitaController extends Controller
{
    public function __construct(
        private CodigoOrdenService $codigoService
    ) {}
    /**
    * Lista todas las citas, con relaciones cargadas.
    *
    * Filtra por estado y por fecha concreta.
    *
    * @param  Request  $request     Petición con filtros opcionales.
    * @return \Illuminate\Http\JsonResponse  Colección de citas.
    */

    public function index(Request $request)
    {
        $query = Cita::with(['usuario', 'vehiculo', 'servicio']);

        // Filtro por estado
        if ($request->has('estado')) {
            $query->where('estado', $request->estado);
        }

        // Filtro por fecha
        if ($request->has('fecha')) {
            $query->whereDate('fecha_hora', $request->fecha);
        }

        // Ordenadas por fecha descendente (las más próximas primero)
        $citas = $query->orderBy('fecha_hora', 'desc')->get();

        return response()->json($citas);
    }

    /**
    * Devuelve el detalle de cualquier cita.
    *
    * @param  int  $id  Identificador de la cita.
    * @return \Illuminate\Http\JsonResponse  Cita con relaciones, o error.
    */

    public function show(int $id)
    {
        $cita = Cita::with(['usuario', 'vehiculo', 'servicio'])->find($id);

        if (! $cita) {
            return response()->json(['mensaje' => 'Cita no encontrada'], 404);
        }

        return response()->json($cita);
    }

    /**
    * Confirma una cita pendiente.
    *
    * Cambia el estado de PENDIENTE a CONFIRMADA. 
    *
    * @param  Request  $request  Petición con 'nif_mecanico' opcional.
    * @param  int      $id        Identificador de la cita.
    * @return \Illuminate\Http\JsonResponse        Cita confirmada, o error.
    */

    public function confirmar(Request $request, int $id)
    {
        $cita = Cita::find($id);

        if (! $cita) {
            return response()->json(['mensaje' => 'Cita no encontrada'], 404);
        }

        // Validación de transición de estado.
        if (! $this->esTransicionValida($cita->estado, 'CONFIRMADA')) {
            return response()->json([
                'mensaje' => "No se puede confirmar una cita en estado {$cita->estado}.", ], 409);
        }

        // Actualizamos estado.
        $cita->update(['estado' => 'CONFIRMADA']);

        return response()->json($cita->fresh()->load(['usuario', 'vehiculo', 'servicio']));
    }

    /**
    * Pasa una cita CONFIRMADA a EN_CURSO.
    *
    * Se llama cuando el vehículo llega al taller y se empieza a atender.
    *

    */

    /**
    * Pasa una cita CONFIRMADA a EN_CURSO y crea automáticamente una orden de reparación si no existe ya.
    *
    * Al iniciar la cita, el vehículo ya está en el taller y se empieza a trabajar en él. 
    * En ese momento se crea la orden de reparación con:
    *  - codigo: generado aleatoriamente por CodigoOrdenService.
    *  - cita_id: la cita que se está iniciando.
    *  - nif_mecanico: NULL (el admin lo asigna después desde el panel de reparaciones).
    *  - descripcion: el comentario de la cita, o un texto por defecto si no tiene.
    *  - estado: RECIBIDO.
    *
    * En caso de que la cita ya tenga una orden, no se crea otra.
    * 
    * @param  int  $id       Identificador de la cita.
    * @return \Illuminate\Http\JsonResponse  Cita actualizada, o error.
     */
    public function iniciar(int $id)
    {
        $cita = Cita::find($id);

        if (! $cita) {
            return response()->json(['mensaje' => 'Cita no encontrada'], 404);
        }

        if (! $this->esTransicionValida($cita->estado, 'EN_CURSO')) {
            return response()->json([
                'mensaje' => "No se puede iniciar una cita en estado {$cita->estado}.",
            ], 409);
        }

        $cita->update(['estado' => 'EN_CURSO']);

        // Crear automáticamente la orden de reparación si no existe.
        if (! $cita->ordenReparacion) {
            $codigo = $this->codigoService->generar();

            OrdenReparacion::create([
                'codigo' => $codigo,
                'cita_id' => $cita->id,
                'nif_mecanico' => null,
                'descripcion' => strip_tags($cita->comentario
                    ? $cita->comentario
                    : 'Reparación iniciada automáticamente desde cita.'),
                'estado' => 'RECIBIDO',
            ]);
        }

        return response()->json($cita->fresh()->load(['usuario', 'vehiculo', 'servicio']));
    }

    /**
    * Pasa una cita EN_CURSO a COMPLETADA.
    *
    * Se llama cuando el trabajo termina y el coche está listo para ser entregado al cliente.
    *
    * @param  int  $id    Identificador de la cita.
    * @return \Illuminate\Http\JsonResponse  Cita actualizada, o error.
    */

    public function completar(int $id)
    {
        $cita = Cita::find($id);

        if (! $cita) {
            return response()->json(['mensaje' => 'Cita no encontrada'], 404);
        }

        if (! $this->esTransicionValida($cita->estado, 'COMPLETADA')) {
            return response()->json([
                'mensaje' => "No se puede completar una cita en estado {$cita->estado}.",
            ], 409);
        }

        $cita->update(['estado' => 'COMPLETADA']);

        return response()->json($cita->fresh()->load(['usuario', 'vehiculo', 'servicio']));
    }

    /**
    * Cancela una cita desde el panel admin.
    *
    * El admin puede cancelar una cita en cualquier estado no terminal (PENDIENTE o CONFIRMADA). 
    * Si la cita ya está EN_CURSO, no se puede cancelar (el trabajo ya ha empezado).
    *
    * @param  int  $id   Identificador de la cita.
    * @return \Illuminate\Http\JsonResponse  Cita actualizada, o error.
    */

    public function cancelar(int $id)
    {
        $cita = Cita::find($id);

        if (! $cita) {
            return response()->json(['mensaje' => 'Cita no encontrada'], 404);
        }

        if (! $this->esTransicionValida($cita->estado, 'CANCELADA')) {
            return response()->json([
                'mensaje' => "No se puede cancelar una cita en estado {$cita->estado}.",
            ], 409);
        }

        $cita->update(['estado' => 'CANCELADA']);

        return response()->json($cita->fresh()->load(['usuario', 'vehiculo', 'servicio']));
    }

    /**
    * Comprueba si una transición de estado es válida.
    *
    * Define la maquina de estados de la cita en un único sitio, para que sea fácil de mantener y gestionar.
    *
    * @param  string  $estadoActual   Estado actual de la cita.
    * @param  string  $estadoDestino  Estado al que se quiere transitar.
    * @return bool                    true si la transición es válida.
    */

    private function esTransicionValida(string $estadoActual, string $estadoDestino): bool
    {
        // Transiciones válidas.
        $transiciones = [
            'PENDIENTE'  => ['CONFIRMADA', 'CANCELADA'],
            'CONFIRMADA'  => ['EN_CURSO', 'CANCELADA'],
            'EN_CURSO'    => ['COMPLETADA'],
            'COMPLETADA'  => [],   // Terminal
            'CANCELADA'   => [],   // Terminal
        ];

        // Si el estado actual no está en aqui arriba, la transición no es válida.
        if (! isset($transiciones[$estadoActual])) {
            return false;
        }

        // La transición es válida si el estado destino está en la lista  de destinos permitidos desde el estado actual.
        return in_array($estadoDestino, $transiciones[$estadoActual])
            || $estadoActual === $estadoDestino;
    }
}