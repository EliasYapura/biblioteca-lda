<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusquedaController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\DashboardController;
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

// ====================================
// AUTENTICACIÓN
// ====================================
// El ingreso es por la API (POST /api/v1/sesiones). La página se muestra siempre, aunque
// haya una sesión abierta: el token vive en la pestaña, y una pestaña nueva no lo tiene.
Route::get('/login', [AuthController::class, 'create'])->name('login');

// PUENTE TRANSITORIO (ver AuthController): abre y cierra la sesión de Laravel que todavía
// usan las páginas que no pasaron a la API.
Route::post('/login/puente', [AuthController::class, 'puente'])
    ->middleware(['auth:sanctum', 'throttle:10,1'])
    ->name('login.puente');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    // ====================================
    // ADMINISTRADOR Y OPERADOR
    // ====================================
    Route::middleware('can:gestionar-biblioteca')->group(function () {
        // Socios (+ gestión de sanciones): sólo las páginas. Los datos, las imágenes del
        // DNI y las operaciones van por la API (/api/v1/socios).
        Route::resource('socios', SocioController::class)
            ->only(['index', 'create', 'show', 'edit'])
            ->whereNumber('socio');

        // Libros y ejemplares: sólo las páginas. Los datos, la portada y las operaciones
        // van por la API (/api/v1/libros y /api/v1/ejemplares).
        Route::resource('libros', LibroController::class)
            ->only(['index', 'create', 'show', 'edit'])
            ->whereNumber('libro');
        Route::get('libros/{libro}/ejemplares', [EjemplarController::class, 'index'])
            ->whereNumber('libro')
            ->name('libros.ejemplares.index');

        // Préstamos
        Route::resource('prestamos', PrestamoController::class)
            ->only(['index', 'create', 'store', 'show']);
        Route::get('prestamos/{prestamo}/devolucion', [PrestamoController::class, 'devolucion'])
            ->name('prestamos.devolucion');
        Route::post('prestamos/{prestamo}/devolucion', [PrestamoController::class, 'devolver'])
            ->name('prestamos.devolver');
        Route::post('prestamos/{prestamo}/renovacion', [PrestamoController::class, 'renovar'])
            ->name('prestamos.renovar');

        // Reservas
        Route::resource('reservas', ReservaController::class)
            ->only(['index', 'create', 'store', 'show']);
        Route::post('reservas/{reserva}/ejecucion', [ReservaController::class, 'ejecutar'])
            ->name('reservas.ejecutar');
        Route::post('reservas/{reserva}/cancelacion', [ReservaController::class, 'cancelar'])
            ->name('reservas.cancelar');

        // Solicitudes de renovación pedidas por los socios desde la aplicación móvil
        Route::prefix('solicitudes-renovacion')->name('solicitudes.')
            ->controller(SolicitudRenovacionController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('{solicitud}/aprobacion', 'aprobar')->name('aprobar');
                Route::post('{solicitud}/rechazo', 'rechazar')->name('rechazar');
            });

        // Búsquedas dinámicas (reemplazan buscar_socio.php, buscar_libro.php, etc.)
        Route::prefix('buscar')->name('buscar.')->group(function () {
            Route::get('socios', [BusquedaController::class, 'socios'])->name('socios');
            Route::get('libros', [BusquedaController::class, 'libros'])->name('libros');
            Route::get('libros/{libro}/ejemplares', [BusquedaController::class, 'ejemplares'])->name('ejemplares');
        });

        // Informes
        Route::prefix('informes')->name('informes.')->controller(InformeController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('prestamos-por-vencer', 'prestamosPorVencer')->name('por-vencer');
            Route::get('prestamos-vencidos', 'prestamosVencidos')->name('vencidos');
            Route::get('reservas-del-dia', 'reservasDelDia')->name('reservas-dia');
            Route::get('historial', 'historial')->name('historial');
        });
    });

    // ====================================
    // SOLO ADMINISTRADOR
    // ====================================
    Route::middleware('can:gestionar-usuarios')->group(function () {
        // Parámetros de la biblioteca: duración de la suspensión por sanciones.
        Route::get('configuracion', [ConfiguracionController::class, 'edit'])
            ->name('configuracion.edit');
        Route::put('configuracion', [ConfiguracionController::class, 'update'])
            ->name('configuracion.update');

        Route::resource('usuarios', UsuarioController::class)->except(['destroy']);
        Route::get('usuarios/{usuario}/password', [UsuarioController::class, 'editPassword'])
            ->name('usuarios.password.edit');
        Route::put('usuarios/{usuario}/password', [UsuarioController::class, 'updatePassword'])
            ->name('usuarios.password.update');
        Route::post('usuarios/{usuario}/baja', [UsuarioController::class, 'darDeBaja'])
            ->name('usuarios.baja');
        Route::post('usuarios/{usuario}/reactivacion', [UsuarioController::class, 'reactivar'])
            ->name('usuarios.reactivar');
    });

    // ====================================
    // PORTAL DEL SOCIO
    // ====================================
    Route::middleware('can:portal-socio')->prefix('mi-cuenta')->name('portal.')
        ->controller(PortalSocioController::class)->group(function () {
            Route::get('perfil', 'perfil')->name('perfil');
            Route::get('perfil/dni/{lado}', 'imagenDni')->whereIn('lado', ['frente', 'dorso'])->name('perfil.dni');
            Route::get('password', 'editPassword')->name('perfil.password.edit');
            Route::put('password', 'updatePassword')->name('perfil.password.update');
            Route::get('prestamos', 'prestamos')->name('prestamos');
            Route::post('prestamos/{prestamo}/renovacion', 'solicitarRenovacion')
                ->name('prestamos.renovacion.solicitar');
            Route::get('reservas', 'reservas')->name('reservas.index');
            Route::get('reservas/nueva', 'createReserva')->name('reservas.create');
            Route::post('reservas/{reserva}/cancelacion', 'cancelarReserva')
                ->whereNumber('reserva')->name('reservas.cancelar');
            Route::post('reservas', 'storeReserva')->name('reservas.store');
            Route::get('libros/{libro}/ejemplares', 'ejemplaresDisponibles')->name('reservas.ejemplares');
        });
});
