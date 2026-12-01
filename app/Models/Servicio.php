<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
* Modelo que representa un servicio del catálogo del taller.
*
* Tabla: servicios (clave primaria: id, int autoincremental).
*
* El catálogo de servicios lo gestiona exclusivamente el admin (crear,
* modificar, borrar).
*/

class Servicio extends Model
{
    protected $table = 'servicios';

    // Esta tabla usa id autoincremental como clave primaria

    // Campos rellenables
    protected $fillable = [
        'nombre',
        'precio',
    ];

    /*
    | 'precio' como decimal:2 para que Eloquent lo devuelva como string con 2 decimales.
    */
    protected $casts = [
        'precio' => 'decimal:2',
    ];

    /**
    * Citas en las que se ha solicitado este servicio.
    *
    * Relación 1:N. Un servicio puede solicitarse en muchas citas a lo
    * largo del tiempo; cada cita es para un único servicio.
    */

    public function citas()
    {
        return $this->hasMany(Cita::class, 'servicio_id', 'id');
    }
}