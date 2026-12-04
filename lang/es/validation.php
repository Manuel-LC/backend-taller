<?php
// lang/es/validation.php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'unique' => 'El valor de :attribute ya está en uso.',
    'max' => [
        'string' => 'El campo :attribute no puede tener más de :max caracteres.',
    ],
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'email' => 'El campo :attribute debe ser un email válido.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'after_or_equal' => 'El campo :attribute debe ser una fecha posterior o igual a :date.',
    'exists' => 'El valor seleccionado en :attribute no es válido.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'in' => 'El valor seleccionado en :attribute no es válido.',
    'numeric' => 'El campo :attribute debe ser un número.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'size' => [
        'string' => 'El campo :attribute debe tener :size caracteres.',
    ],

    'attributes' => [
        'dni' => 'DNI',
        'nombre' => 'nombre',
        'email' => 'email',
        'password' => 'contraseña',
        'telefono' => 'teléfono',
        'matricula' => 'matrícula',
        'marca_modelo' => 'marca y modelo',
        'anio_matriculacion' => 'año de matriculación',
        'tipo_combustible' => 'tipo de combustible',
        'kilometraje' => 'kilometraje',
        'fecha_hora' => 'fecha y hora',
        'servicio_id' => 'servicio',
        'cita_id' => 'cita',
        'nif_mecanico' => 'mecánico',
        'descripcion' => 'descripción',
        'precio' => 'precio',
        'nif' => 'NIF',
        'username' => 'usuario',
    ],
];