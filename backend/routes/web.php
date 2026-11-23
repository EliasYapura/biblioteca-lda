<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentacionApiController;
use App\Http\Controllers\EjemplarController;
use App\Http\Controllers\InformeController;
use App\Http\Controllers\LibroController;
use App\Http\Controllers\PortalSocioController;
use App\Http\Controllers\PrestamoController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\SocioController;
use App\Http\Controllers\SolicitudRenovacionController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Páginas de la interfaz web
|--------------------------------------------------------------------------
|
| Sólo devuelven el diseño (Blade): no traen datos ni ejecutan operaciones, y por eso no
| piden sesión. Todo lo demás va por la API (routes/api.php) con el token que el navegador
| guarda en sessionStorage (docs/api-contrato.md, 1.4).
|
| Cada página declara el permiso que necesita (@section('permiso')). Sin token, el
| navegador va a la página de ingreso; sin el permiso, al inicio
| (resources/js/paginas/marco.js). Eso es comodidad, no seguridad: los datos los protege
| el permiso de cada endpoint de la API.
|
*/

// El ingreso es por la API (POST /api/v1/sesiones).
Route::get('/login', [AuthController::class, 'create'])->name('login');

Route::get('/', DashboardController::class)->name('dashboard');

// Documentación de la API (OpenAPI en docs/openapi.yaml), navegable y para probarla.
Route::get('/documentacion-api', [DocumentacionApiController::class, 'show'])->name('documentacion-api');
Route::get('/documentacion-api/openapi.yaml', [DocumentacionApiController::class, 'especificacion'])
    ->name('documentacion-api.especificacion');

// ====================================
// ADMINISTRADOR Y OPERADOR
// ====================================
Route::resource('socios', SocioController::class)
    ->only(['index', 'create', 'show', 'edit'])
    ->whereNumber('socio');

Route::resource('libros', LibroController::class)
    ->only(['index', 'create', 'show', 'edit'])
    ->whereNumber('libro');
Route::get('libros/{libro}/ejemplares', [EjemplarController::class, 'index'])
    ->whereNumber('libro')
    ->name('libros.ejemplares.index');

Route::resource('prestamos', PrestamoController::class)
    ->only(['index', 'create', 'show'])
    ->whereNumber('prestamo');
Route::get('prestamos/{prestamo}/devolucion', [PrestamoController::class, 'devolucion'])
    ->whereNumber('prestamo')
    ->name('prestamos.devolucion');

Route::resource('reservas', ReservaController::class)
    ->only(['index', 'create', 'show'])
    ->whereNumber('reserva');

// Solicitudes de renovación pedidas por los socios desde la aplicación móvil.
Route::get('solicitudes-renovacion', [SolicitudRenovacionController::class, 'index'])
    ->name('solicitudes.index');

// Los informes son filtros de /api/v1/prestamos y /api/v1/reservas.
Route::prefix('informes')->name('informes.')->controller(InformeController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('prestamos-por-vencer', 'prestamosPorVencer')->name('por-vencer');
    Route::get('prestamos-vencidos', 'prestamosVencidos')->name('vencidos');
    Route::get('reservas-del-dia', 'reservasDelDia')->name('reservas-dia');
    Route::get('historial', 'historial')->name('historial');
});

// ====================================
// SOLO ADMINISTRADOR
// ====================================
Route::get('configuracion', [ConfiguracionController::class, 'edit'])
    ->name('configuracion.edit');

Route::resource('usuarios', UsuarioController::class)
    ->only(['index', 'create', 'show', 'edit'])
    ->whereNumber('usuario');
Route::get('usuarios/{usuario}/password', [UsuarioController::class, 'editPassword'])
    ->whereNumber('usuario')
    ->name('usuarios.password.edit');

// ====================================
// PORTAL DEL SOCIO
// ====================================
// Usa los mismos endpoints que la aplicación (/api/v1/cuenta, /prestamos, /reservas…).
Route::prefix('mi-cuenta')->name('portal.')->controller(PortalSocioController::class)->group(function () {
    Route::get('perfil', 'perfil')->name('perfil');
    Route::get('password', 'editPassword')->name('perfil.password.edit');
    Route::get('prestamos', 'prestamos')->name('prestamos');
    Route::get('reservas', 'reservas')->name('reservas.index');
    Route::get('reservas/nueva', 'createReserva')->name('reservas.create');
});
