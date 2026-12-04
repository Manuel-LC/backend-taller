<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
* Controlador que registra un nuevo cliente en el sistema.
*
* Endpoint: POST /api/auth/register
*
* Valida los datos de entrada, crea el usuario en la tabla 'usuarios'
* con la contraseña hasheada y devuelve el usuario creado (sin password).
*
* No inicia sesión el cliente debe hacer login después.
*/

class RegistroController extends Controller
{
    /**
    * Procesa el registro.
    *
    * Flujo:
    *  1. Valida los datos (dni, nombre, email, password, telefono).
    *  2. Hashea la contraseña con bcrypt (Hash::make).
    *  3. Crea el usuario en la BBDD.
    *  4. Devuelve con los datos del usuario.
    *
    * @param  Request  $request     Petición con los datos del formulario.
    * @return \Illuminate\Http\JsonResponse        Usuario creado, sin password.
    */

    public function __invoke(Request $request)
    {
        // Reglas de validación. 
        // 'confirmed' obliga a que el frontend envíe
        // 'password' y 'password_confirmation' con el mismo valor.
        // 'unique' evita duplicados.
       
        $datos = $request->validate([
            'dni' => ['required', 'string', 'size:9', 'unique:usuarios,dni'],
            'nombre' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:50', 'unique:usuarios,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed',  'regex:/^(?=.*[0-9])(?=.*[^a-zA-Z0-9]).{8,}$/'],
            'telefono' => ['required', 'string', 'size:9'],
        ], [
            'password.regex' => 'La contraseña debe tener mínimo 8 caracteres, un número y un símbolo.',
            'password.min' => 'La contraseña debe tener mínimo 8 caracteres.',
        ]);
       
        $usuario = Usuario::create([
            'dni' => strtoupper($datos['dni']),
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'password' => Hash::make($datos['password']),
            'telefono' => $datos['telefono'],
        ]);

        // Devolvemos el usuario. 
        // La password no se devuelve porque está en $hidden en el modelo Usuario.

        return response()->json($usuario, 201);
    }
}