<?php

use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Admin\ServicioController as AdminServicioController;
use App\Http\Controllers\Admin\VehiculoController as AdminVehiculoController;
use App\Http\Controllers\Admin\CitaController as AdminCitaController;
use App\Http\Controllers\Admin\OrdenReparacionController as AdminOrdenReparacionController;
use App\Http\Controllers\Admin\MecanicoController as AdminMecanicoController;

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\LoginAdminController;
use App\Http\Controllers\Auth\LoginClienteController;
use App\Http\Controllers\Auth\RegistroController;

use App\Http\Controllers\ServicioController;
use App\Http\Controllers\VehiculoController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\OrdenReparacionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas públicas de autenticación
|--------------------------------------------------------------------------
| No requieren sesión previa.
*/
Route::post('/auth/register', RegistroController::class);
Route::post('/auth/login', LoginClienteController::class);
Route::post('/auth/login/admin', LoginAdminController::class);
Route::get('/auth/me', [AuthController::class, 'me']);
Route::post('/auth/logout', [AuthController::class, 'logout']);
Route::middleware('auth:web')->delete('/auth/cuenta', [AuthController::class, 'eliminarCuenta']);
Route::middleware('auth:web')->put('/auth/perfil', [AuthController::class, 'actualizarPerfil']);
Route::get('/auth/me/admin', [AuthController::class, 'meAdmin']);
Route::get('/servicios', [ServicioController::class, 'index']);
Route::get('/servicios/{id}', [ServicioController::class, 'show']);

/*
|--------------------------------------------------------------------------
| Rutas del cliente (guard 'web')
|--------------------------------------------------------------------------
| Protegidas con el middleware 'auth:web'. Solo accesibles para clientes autenticados.
*/
Route::middleware('auth:web')->group(function () {
    // Vehículos del cliente autenticado
    Route::get('/vehiculos', [VehiculoController::class, 'index']);
    Route::get('/vehiculos/{matricula}', [VehiculoController::class, 'show']);
    Route::post('/vehiculos', [VehiculoController::class, 'store']);
    Route::put('/vehiculos/{matricula}', [VehiculoController::class, 'update']);
    Route::delete('/vehiculos/{matricula}', [VehiculoController::class, 'destroy']);

    // Citas del cliente
    Route::get('/citas/disponibilidad', [CitaController::class, 'disponibilidad']);
    Route::get('/citas', [CitaController::class, 'index']);
    Route::get('/citas/{id}', [CitaController::class, 'show']);
    Route::post('/citas', [CitaController::class, 'store']);
    Route::patch('/citas/{id}/cancelar', [CitaController::class, 'cancelar']);

    // Reparaciones
    Route::get('/reparaciones', [OrdenReparacionController::class, 'index']);
    Route::get('/reparaciones/vehiculo/{matricula}', [OrdenReparacionController::class, 'historialVehiculo']);
    Route::get('/reparaciones/{codigo}', [OrdenReparacionController::class, 'show']);
});

/*
|--------------------------------------------------------------------------
| Rutas del panel (guard 'admin')
|--------------------------------------------------------------------------
| Protegidas con el middleware 'auth:admin' y agrupadas bajo el prefijo 'admin'. 
| Quien entra por aquí tiene acceso completo al panel.
*/
Route::middleware('auth:admin')->prefix('admin')->group(function () {
    // Gestión de clientes
    Route::get('/clientes', [UsuarioController::class, 'index']);
    Route::get('/clientes/{dni}', [UsuarioController::class, 'show']);

    // Gestión de vehículos (todos, sin filtro de propiedad)
    Route::get('/vehiculos', [AdminVehiculoController::class, 'index']);
    Route::get('/vehiculos/{matricula}', [AdminVehiculoController::class, 'show']);

    // CRUD completo de servicios
    Route::get('/servicios', [AdminServicioController::class, 'index']);
    Route::get('/servicios/{id}', [AdminServicioController::class, 'show']);
    Route::post('/servicios', [AdminServicioController::class, 'store']);
    Route::put('/servicios/{id}', [AdminServicioController::class, 'update']);
    Route::delete('/servicios/{id}', [AdminServicioController::class, 'destroy']);

    // Gestión de citas (cambios de estado)
    Route::get('/citas', [AdminCitaController::class, 'index']);
    Route::get('/citas/{id}', [AdminCitaController::class, 'show']);
    Route::patch('/citas/{id}/confirmar', [AdminCitaController::class, 'confirmar']);
    Route::patch('/citas/{id}/iniciar', [AdminCitaController::class, 'iniciar']);
    Route::patch('/citas/{id}/completar', [AdminCitaController::class, 'completar']);
    Route::patch('/citas/{id}/cancelar', [AdminCitaController::class, 'cancelar']);

    // Gestión de reparaciones
    Route::get('/reparaciones', [AdminOrdenReparacionController::class, 'index']);
    Route::get('/reparaciones/{codigo}', [AdminOrdenReparacionController::class, 'show']);
    Route::post('/reparaciones', [AdminOrdenReparacionController::class, 'store']);
    Route::patch('/reparaciones/{codigo}/estado', [AdminOrdenReparacionController::class, 'cambiarEstado']);
    Route::put('/reparaciones/{codigo}', [AdminOrdenReparacionController::class, 'update']);

    // Gestión de mecánicos
    Route::get('/mecanicos', [AdminMecanicoController::class, 'index']);
    Route::get('/mecanicos/{nif}', [AdminMecanicoController::class, 'show']);
    Route::post('/mecanicos', [AdminMecanicoController::class, 'store']);
    Route::put('/mecanicos/{nif}', [AdminMecanicoController::class, 'update']);
    Route::delete('/mecanicos/{nif}', [AdminMecanicoController::class, 'destroy']);
});