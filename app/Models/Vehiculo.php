<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
* Modelo que representa un vehículo de un cliente.
*
* Tabla: vehiculos (clave primaria: matricula, VARCHAR(7)).
*
* Un cliente puede tener varios vehículos.
*/

class Vehiculo extends Model
{
    // Tabla "vehiculo" con clave primaria "matricula"
    protected $table = 'vehiculos';
    protected $primaryKey = 'matricula';

    // La clave primaria no es autoincremental ni numérica
    public $incrementing = false;
    protected $keyType = 'string';

    // Campos rellenables
    protected $fillable = [
        'matricula',
        'usuario_dni',
        'marca_modelo',
        'anio_matriculacion',
        'tipo_combustible',
        'kilometraje',
        'fecha_proxima_revision',
        'observaciones',
    ];

    protected $casts = [
        'kilometraje' => 'integer',
        'anio_matriculacion' => 'integer',
        'fecha_proxima_revision' => 'date',
    ];

    /**
    * Cliente propietario del vehículo.
    *
    * Relación N:1. Un vehículo pertenece a un único usuario. 
    * Se invoca como $vehiculo->usuario y devuelve el modelo Usuario correspondiente.
    */

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_dni', 'dni');
    }

    /**
    * Citas en las que ha asistido este vehículo.
    *
    * Relación 1:N. Un vehículo puede asistir a muchas citas a lo largo
    * del tiempo; cada cita es para un único vehículo.
    */
    
    public function citas()
    {
        return $this->hasMany(Cita::class, 'matricula_vehiculo', 'matricula');
    }
}