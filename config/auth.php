<?php

/**
* Configuración de autenticación de la aplicación.
*
* Define los "guards", que saben cómo autenticar a un usuario
* y cómo mantenerlo autenticado entre peticiones. 
* En esta aplicación hay dos guards, ambos basados en sesión/cookie:
*
*  - 'web'   -> autentica a los clientes contra la tabla 'usuarios'.
*  - 'admin' -> autentica al panel de administrador contra la tabla 'login_admin'.
*
* La separación en dos guards permite que un cliente y una cuenta del panel
* tengan sesiones independientes. Un cliente no puede, aunque envíe la cookie
* correcta, acceder a las rutas del panel, y viceversa.
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Guard por defecto
    |--------------------------------------------------------------------------
    |
    | Guard utilizado cuando se aplica el middleware 'auth' sin especificar
    | cuál. Cualquier ruta protegida con 'auth' exigirá login de
    | cliente. Las rutas del panel usan 'auth:admin' explícitamente.
    |
    */

    'defaults' => [
        'guard' => 'web',
        'passwords' => null,
    ],


    /*
    |--------------------------------------------------------------------------
    | Definición de guards
    |--------------------------------------------------------------------------
    | Driver 'session': mantiene sesión en cookie.
    | Provider (declarados abajo): busca las credenciales en la tabla correspondiente.
    */

    'guards' => [
        // Guard de clientes. 
        'web' => [
            'driver' => 'session',
            'provider' => 'usuarios',
        ],

        // Guard del panel admin.
        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Providers (de dónde salen los usuarios que cada guard autentica)
    |--------------------------------------------------------------------------
    */

    'providers' => [
        // Provider de clientes: usa el modelo Eloquent App\Models\Usuario.
        'usuarios' => [
            'driver' => 'eloquent',
            'model' => App\Models\Usuario::class,
        ],

        // Provider del panel: usa el modelo App\Models\LoginAdmin.
        'admins' => [
            'driver' => 'eloquent',
            'model' => App\Models\LoginAdmin::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Reset Passwords
    |--------------------------------------------------------------------------
    */

    'passwords' => [
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
