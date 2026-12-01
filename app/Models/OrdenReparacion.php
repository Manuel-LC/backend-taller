<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
* Modelo que representa una orden de reparación.
*
* Tabla: ordenes_reparacion (clave primaria: codigo, VARCHAR(20)).
*
* Una orden de reparación nace siempre de una cita confirmada.
* La crea un empleado desde el panel del taller cuando el coche entra a repararse. 
* El cliente nunca crea órdenes de reparación, solo consulta su estado e historial.
*
* El mecánico responsable se asigna al crear la orden y es obligatorio porque toda reparación 
* tiene un mecánico responsable.
*
* El código (formato OR-XXXXXX) se genera en la aplicación al
* crear la orden, con reintento si hay coincidencia.
*/

class OrdenReparacion extends Model
{
    // Tabla "ordenes_reparacion" con clave primaria "codigo"
    protected $table = 'ordenes_reparacion';
    protected $primaryKey = 'codigo';

    // La clave primaria no es autoincremental ni numérica
    public $incrementing = false;
    protected $keyType = 'string';

    // Campos rellenables
    protected $fillable = [
        'codigo',
        'cita_id',
        'nif_mecanico',
        'descripcion',
        'estado',
    ];

    /**
    * Cita de la que nace esta orden de reparación.
    *
    * Relación 1:1. La clave foránea 'cita_id' tiene restricción UNIQUE en
    * la BBDD, garantizando que una cita no pueda tener dos órdenes.
    */
    
    public function cita()
    {
        return $this->belongsTo(Cita::class, 'cita_id', 'id');
    }

    /**
    * Mecánico responsable de esta reparación.
    *
    * Asignado al crear la orden. Puede ser NULL si aún no se ha asignado nadie.
    */
    public function mecanico()
    {
        return $this->belongsTo(Mecanico::class, 'nif_mecanico', 'nif');
    }
}