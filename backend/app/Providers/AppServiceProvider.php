<?php

namespace App\Providers;

use App\Models\Usuario;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        $this->definirPermisos();
        $this->definirLimitesDeIntentos();
    }

    /**
     * Reemplaza las verificaciones manuales de utils/auth.php (verificarRol).
     * Se usan en rutas (middleware "can"), controladores y en el menú (@can).
     */
    private function definirPermisos(): void
    {
        // Administrador y Operador: socios, libros, préstamos, reservas, informes.
        Gate::define('gestionar-biblioteca', fn (Usuario $usuario) => $usuario->esPersonal());

        // Solo Administrador: gestión de usuarios del sistema.
        Gate::define('gestionar-usuarios', fn (Usuario $usuario) => $usuario->esAdministrador());

        // Solo Socio con ficha vinculada: su perfil, préstamos y reservas.
        Gate::define('portal-socio', fn (Usuario $usuario) => $usuario->esSocio() && $usuario->id_socio !== null);

        // API de la aplicación móvil. Se vuelve a evaluar en cada pedido: si la cuenta o
        // el socio se dan de baja, un token que todavía no venció deja de servir.
        Gate::define('usar-app-socio', fn (Usuario $usuario) => $usuario->puedeUsarLaApp());
    }

    /**
     * Límites de intentos de la API pública. Al superarlos la API responde 429.
     */
    private function definirLimitesDeIntentos(): void
    {
        // Ingreso: 5 por minuto por cuenta y dirección, igual que el login web.
        RateLimiter::for('api-ingreso', fn (Request $request) => Limit::perMinute(5)->by(
            Str::lower((string) $request->input('nombre_usuario')).'|'.$request->ip()
        ));

        // Registro: 5 por minuto por dirección. Frena la prueba sistemática de
        // combinaciones de DNI y correo para dar con una cuenta sin reclamar.
        RateLimiter::for('api-registro', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        // Catálogo público: holgado para navegar, pero acota a quien lo recorre en masa.
        RateLimiter::for('api-publico', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
    }
}
