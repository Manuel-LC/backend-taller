<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mecanico;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Controlador del panel de administrador para gestionar mecánicos.
 *
 * Endpoints (bajo /api/admin/mecanicos, protegidos con auth:admin):
 *  - GET    /mecanicos        -> lista todos los mecánicos.
 *  - GET    /mecanicos/{nif}  -> datos de un mecánico.
 *  - POST   /mecanicos        -> crea un mecánico.
 *  - PUT    /mecanicos/{nif}  -> actualiza un mecánico.
 *  - DELETE /mecanicos/{nif}  -> elimina un mecánico.
 *
 * Los mecánicos se registran para poder asignarlos como responsables de citas y reparaciones.
 */
class MecanicoController extends Controller
{
    /**
     * Lista todos los mecánicos.
     */
    public function index()
    {
        return response()->json(Mecanico::all());
    }

    /**
     * Devuelve datos de un mecánico.
     */
    public function show(string $nif)
    {
        $mecanico = Mecanico::where('nif', $nif)->first();

        if (! $mecanico) {
            return response()->json(['mensaje' => 'Mecánico no encontrado'], 404);
        }

        return response()->json($mecanico);
    }

    /**
     * Crea un mecánico nuevo.
     */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nif' => ['required', 'string', 'size:9', 'unique:mecanicos,nif'],
            'nombre' => ['required', 'string', 'max:200'],
            'telefono' => ['required', 'string', 'size:9'],
        ]);

        $mecanico = Mecanico::create([
            'nif' => strtoupper($datos['nif']),
            'nombre' => $datos['nombre'],
            'telefono' => $datos['telefono'],
        ]);

        return response()->json($mecanico, 201);
    }

    /**
     * Actualiza un mecánico.
     */
    public function update(Request $request, string $nif)
    {
        $mecanico = Mecanico::where('nif', $nif)->first();

        if (! $mecanico) {
            return response()->json(['mensaje' => 'Mecánico no encontrado'], 404);
        }

        $datos = $request->validate([
            'nif' => ['sometimes', 'string', 'size:9', Rule::unique('mecanicos', 'nif')->ignore($nif, 'nif')],
            'nombre' => ['sometimes', 'string', 'max:200'],
            'telefono' => ['sometimes', 'string', 'size:9'],
        ]);

        $mecanico->update($datos);

        return response()->json($mecanico);
    }

    /**
     * Elimina un mecánico.
     *
     * Si el mecánico tiene citas asignadas, la clave foranea de citas tiene ON DELETE SET NULL, 
     * así que las citas quedan sin mecánico asignado (no se pierden).
     */
    public function destroy(string $nif)
    {
        $mecanico = Mecanico::where('nif', $nif)->first();

        if (! $mecanico) {
            return response()->json(['mensaje' => 'Mecánico no encontrado'], 404);
        }

        $mecanico->delete();

        return response()->json(['mensaje' => 'Mecánico eliminado']);
    }
}