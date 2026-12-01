<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo que representa a un mecánico del taller.
 *
 * Tabla: mecanicos (clave primaria: nif, CHAR(9)).
 *
 * Esta tabla solo guarda datos del mecánico (nombre, teléfono) 
 * para poder asignarlo como responsable de una cita cuando se confirma desde el panel.
 */

class Mecanico extends Model
{
    // Tabla "mecanicos" con clave primaria "nif"
    protected $table = 'mecanicos';
    protected $primaryKey = 'nif';

    // La clave primaria no es autoincremental ni numérica
    public $incrementing = false;
    protected $keyType = 'string';

    // Campos rellenables
    protected $fillable = [
        'nif',
        'nombre',
        'telefono',
    ];

    /**
    * Citas en las que este mecánico es el responsable.
    *
    * Relación 1:N. Una cita pendiente no tiene mecánico asignado; se le asigna al confirmar.
    */
    
    public function citas()
    {
        return $this->hasMany(Cita::class, 'nif_mecanico', 'nif');
    }
}