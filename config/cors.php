<?php


/**
* Configuración de CORS (Cross-Origin Resource Sharing).
*
* Determina qué orígenes pueden hacer peticiones a la API y con qué
* permisos. Esto es muy importante cuando el frontend y el backend están en dominios distintos.
*
* Sin esta configuración, el navegador bloquea las peticiones
* por cuestiones de seguridad (Same-Origin Policy) y ninguna llamada al
* backend funcionaría desde React.
*/

return [

    // Rutas a las que se aplica la política CORS.
    // 'sanctum/csrf-cookie' está incluida porque es el endpoint que el
    // frontend llama primero para inicializar el flujo de auth.
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'logout'],

    // Métodos HTTP permitidos: todos
    'allowed_methods' => ['*'],

    // Orígenes que pueden hacer peticiones con credenciales.
    'allowed_origins' => ['http://localhost:5173'],   // Dominio del frontend

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    /*
    | Si esto no es true, el navegador no enviará las
    | cookies de sesión al backend y no se podrá hacer login.
    */
    'supports_credentials' => true,

];