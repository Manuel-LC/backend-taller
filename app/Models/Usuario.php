<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
* Modelo que representa a un cliente del taller.
*
* Tabla: usuarios (clave primaria: dni, CHAR(9)).
*
* Hereda de Authenticatable (no de Model) porque este modelo es el que
* Sanctum autentica contra el guard 'web'. Authenticatable le da los
* métodos necesarios para que Auth::attempt() pueda comparar contraseñas
* hasheadas y mantener la sesión.
*/

class Usuario extends Authenticatable
{
    use Notifiable;

    // Tabla "usuarios" con clave primaria "dni"
    protected $table = 'usuarios';
    protected $primaryKey = 'dni';

    // La clave primaria no es autoincremental ni numérica
    public $incrementing = false;
    protected $keyType = 'string';

    // Campos rellenables
    protected $fillable = [
        'dni',
        'nombre',
        'email',
        'password',
        'telefono',
    ];

    // La contraseña estará oculta, nunca se devuelve en JSON
    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'fecha_registro' => 'datetime',
    ];

    /**
    * Vehículos que pertenecen a este cliente.
    *
    * Relación 1:N: un usuario tiene muchos vehículos. 
    */

    public function vehiculos()
    {
        return $this->hasMany(Vehiculo::class, 'usuario_dni', 'dni');
    }

    /**
    * Citas solicitadas por este cliente.
    *
    * Relación 1:N: un usuario puede solicitar muchas citas. 
    * Una cita puede quedar huérfana (dni_usuario = NULL) si el usuario se borra.
    */
    
    public function citas()
    {
        return $this->hasMany(Cita::class, 'dni_usuario', 'dni');
    }
}