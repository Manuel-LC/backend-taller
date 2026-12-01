<?php

/**
 * Configuración del taller.
 *
 * Aquí se definen las constantes operativas del taller: horario de
 * apertura y cierre, días laborables y duración de los slots de cita.
 */
return [

    /*
    |----------------------------------------------------------------------
    | Horario del taller (formato 24h)
    |----------------------------------------------------------------------
    */
    'horario' => [
        // Turno de mañana
        'manana' => [
            'inicio' => '09:00',
            'fin'    => '13:30',
        ],

        // Turno de tarde
        'tarde' => [
            'inicio' => '16:00',
            'fin'    => '19:30',
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | Días laborables (formato numérico ISO-8601)
    |----------------------------------------------------------------------
    | El 1 es Lunes, 2 Martes, así hasta el 7 Domingo.
    | El taller trabaja de lunes a viernes. Sábado y domingo cerrado.
    */
    'dias_laborables' => [1, 2, 3, 4, 5],

    /*
    |----------------------------------------------------------------------
    | Duración de cada slot de cita (en minutos)
    |----------------------------------------------------------------------
    | Cada slot es una franja fija en la que un cliente puede pedir cita.
    | Por defecto 30 minutos: 9:00, 9:30, 10:00, 10:30, ...
    */
    'duracion_slot' => 30,

    /*
    |----------------------------------------------------------------------
    | Antelación mínima para reservar (en minutos)
    |----------------------------------------------------------------------
    | El cliente no puede reservar una cita con menos antelación que
    | este valor. Por defecto 60 minutos: si son las 10:30, no puede
    | reservar para las 10:00 ni para las 11:00 (porque quedarían menos
    | de 60 minutos de antelación).
    |
    | Impide que un cliente pida cita para "ahora mismo" y evita problemas
    | de planificación para el taller.
    */
    'antelacion_minima' => 60,

];