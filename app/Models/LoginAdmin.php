<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Modelo que representa una cuenta de acceso al panel de administrador de taller.
 *
 * Tabla: login_admin (clave primaria: id, int autoincremental).
 *
 * Hereda de Authenticatable porque es el modelo que Sanctum autentica
 * contra el guard 'admin'.
 */

class LoginAdmin extends Authenticatable
{
    use Notifiable;

    protected $table = 'login_admin';

    // Esta tabla usa id autoincremental como clave primaria, por lo tanto, no lo configuramos.

    // Campos rellenables
    protected $fillable = [
        'username',
        'password',
    ];

    // La contraseña estará oculta, nunca se devuelve en JSON
    protected $hidden = [
        'password',
    ];
}