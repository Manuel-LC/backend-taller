<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
* Modelo que representa una cita solicitada por un cliente.
*
* Tabla: citas (clave primaria: id, int autoincremental).
*
* El cliente crea la cita en estado PENDIENTE. El admin la confirma o cancela. 
* Cuando llega el vehículo al taller, pasa a EN_CURSO. Al terminar, a COMPLETADA. 
* Una cita CONFIRMADA puede tener una orden de reparación asociada (relación 1:1).
*/

class Cita extends Model
{
    protected $table = 'citas';

    // Esta tabla usa id autoincremental como clave primaria; no se declara.

    // Campos rellenables
    protected $fillable = [
        'dni_usuario',
        'matricula_vehiculo',
        'servicio_id',
        'fecha_hora',
        'estado',
        'comentario',
    ];

    /*
      Cast 'fecha_hora' como datetime para poder usar métodos como
      ->format('d/m/Y H:i') o comparaciones ->gt($otraFecha).
    */
    protected $casts = [
        'fecha_hora' => 'datetime',
    ];

    /**
    * Cliente que solicitó la cita.
    *
    * Relación N:1. Puede ser null si el usuario se borró (la cita se cancela).
    */

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'dni_usuario', 'dni');
    }

    /**
    * Vehículo que asiste a la cita.
    *
    * Relación N:1. Puede ser null si el vehículo se borró (la cita se cancela).
    */

    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class, 'matricula_vehiculo', 'matricula');
    }

    /**
    * Servicio solicitado en la cita.
    *
    * Relación N:1. No puede ser null: el servicio no se puede borrar si
    * tiene citas asociadas (clave foranea con ON DELETE RESTRICT en la bbdd).
    */

    public function servicio()
    {
        return $this->belongsTo(Servicio::class, 'servicio_id', 'id');
    }

    /**
    * Orden de reparación generada a partir de esta cita (si la hay).
    *
    * Relación 1:1. Una cita genera como mucho una orden de reparación,
    * que se crea cuando el coche entra al taller. Antes de eso, esta
    * relación devuelve null.
    */
    
    public function ordenReparacion()
    {
        return $this->hasOne(OrdenReparacion::class, 'cita_id', 'id');
    }
}