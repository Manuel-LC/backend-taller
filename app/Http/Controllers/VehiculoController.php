<?php

namespace App\Http\Controllers;

use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
* Controlador que usa cliente para gestionar sus vehículos.
*
* Endpoints (/api/vehiculos, protegido con auth:web):
*  - GET    /vehiculos             -> lista los vehículos.
*  - GET    /vehiculos/{matricula} -> datos de un vehículo.
*  - POST   /vehiculos             -> crea un vehículo.
*  - PUT    /vehiculos/{matricula} -> actualiza un vehículo.
*  - DELETE /vehiculos/{matricula} -> elimina un vehículo.
*
* En show/update/destroy, después de buscar el vehículo, se comprueba que pertenece 
* al cliente logueado. Si no, devuelve error.
* Esto impide que un cliente acceda a los vehículos de otro cliente.
*/

class VehiculoController extends Controller
{
    /**
    * Lista los vehículos del cliente autenticado.
    *
    * @return \Illuminate\Http\JsonResponse  Colección de vehículos.
    */

    public function index()
    {
        // Solo los vehículos del cliente autenticado
        $vehiculos = Vehiculo::where('usuario_dni', Auth::guard('web')->user()->dni)->get();

        return response()->json($vehiculos);
    }

    /**
    * Devuelve los datos de un vehículo.
    *
    * @param  string  $matricula    Matrícula del vehículo a consultar.
    * @return \Illuminate\Http\JsonResponse        Vehículo, o error.
    */

    public function show(string $matricula)
    {
        $vehiculo = Vehiculo::where('matricula', $matricula)->first();

        if (! $vehiculo) {
            return response()->json(['mensaje' => 'Vehículo no encontrado'], 404);
        }

        // Comprobamos que el vehículo sea del usuario logeado.
        if ($vehiculo->usuario_dni !== Auth::guard('web')->user()->dni) {
            return response()->json(['mensaje' => 'No autorizado'], 403);
        }

        return response()->json($vehiculo);
    }

    /**
    * Crea un vehículo para el cliente autenticado.
    *
    * @param  Request  $request     Datos del vehículo a crear.
    * @return \Illuminate\Http\JsonResponse        Vehículo creado.
    */

    public function store(Request $request)
    {
        $datos = $request->validate([
            'matricula' => ['required', 'string', 'max:7', 'unique:vehiculos,matricula', 'regex:/^\d{4}[A-Z]{3}$/'],
            'marca_modelo' => ['required', 'string', 'max:50'],
            'anio_matriculacion' => ['nullable', 'integer', 'min:1900', 'max:' . date('Y')],
            'tipo_combustible' => ['required', 'in:GASOLINA,DIESEL,HIBRIDO,ELECTRICO,OTRO'],
            'kilometraje' => ['required', 'integer', 'min:0'],
            'fecha_proxima_revision' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string'],
        ]);

        /* Forzamos que el vehículo se asigne al cliente autenticado,
        *  ignorando cualquier usuario_dni que venga en la petición
        */
        $datos['usuario_dni'] = Auth::guard('web')->user()->dni;

        $vehiculo = Vehiculo::create($datos);

        return response()->json($vehiculo, 201);
    }

    /**
    * Actualiza un vehículo del cliente autenticado.
    *
    * @param  Request  $request     Datos a actualizar.
    * @param  string   $matricula   Matrícula del vehículo.
    * @return \Illuminate\Http\JsonResponse          Vehículo actualizado, o error.
    */

    public function update(Request $request, string $matricula)
    {
        $vehiculo = Vehiculo::where('matricula', $matricula)->first();

        if (! $vehiculo) {
            return response()->json(['mensaje' => 'Vehículo no encontrado'], 404);
        }

        // Se comprueba la propiedad del vehículo
        if ($vehiculo->usuario_dni !== Auth::guard('web')->user()->dni) {
            return response()->json(['mensaje' => 'No autorizado'], 403);
        }

        $datos = $request->validate([
            'matricula' => ['required', 'string', 'max:7', Rule::unique('vehiculos', 'matricula')->ignore($matricula, 'matricula'), 'regex:/^\d{4}[A-Z]{3}$/'],
            'marca_modelo' => ['string', 'max:50'],
            'anio_matriculacion' => ['nullable', 'integer', 'min:1900', 'max:' . date('Y')],
            'tipo_combustible' => ['required', 'in:GASOLINA,DIESEL,HIBRIDO,ELECTRICO,OTRO'],
            'kilometraje' => ['required', 'integer', 'min:0'],
            'fecha_proxima_revision' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string'],
        ]);

        $vehiculo->update($datos);

        return response()->json($vehiculo);
    }

    /**
    * Elimina un vehículo del cliente autenticado.
    *
    * @param  string  $matricula    Matrícula del vehículo a eliminar.
    * @return \Illuminate\Http\JsonResponse        Mensaje de confirmación.
    */

    public function destroy(string $matricula)
    {
        $vehiculo = Vehiculo::where('matricula', $matricula)->first();

        if (! $vehiculo) {
            return response()->json(['mensaje' => 'Vehículo no encontrado'], 404);
        }

        // Se comprueba la propiedad del vehículo antes de borrar
        if ($vehiculo->usuario_dni !== Auth::guard('web')->user()->dni) {
            return response()->json(['mensaje' => 'No autorizado'], 403);
        }

        $vehiculo->delete();

        return response()->json(['mensaje' => 'Vehículo eliminado']);
    }
}