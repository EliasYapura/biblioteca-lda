<?php

namespace App\Providers;

use App\Models\Usuario;
use App\Support\Permiso;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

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
     * Un Gate por cada permiso del sistema (App\Support\Permiso). Protegen las rutas de la
     * API con el middleware "can" y se evalúan en cada pedido con el rol que el usuario
     * tiene en ese momento.
     *
     * Reemplazan las verificaciones manuales de utils/auth.php (verificarRol).
     */
    private function definirPermisos(): void
    {
        foreach (Permiso::todos() as $permiso) {
            Gate::define($permiso, fn (Usuario $usuario) => $usuario->tienePermiso($permiso));
        }

        // Gates de las páginas web, que todavía se autentican con la sesión de Laravel.
        // Se expresan con los mismos permisos para que la regla esté en un solo lugar.
        Gate::define('gestionar-biblioteca', fn (Usuario $usuario) => $usuario->tienePermiso(Permiso::SOCIOS_GESTIONAR));
        Gate::define('gestionar-usuarios', fn (Usuario $usuario) => $usuario->tienePermiso(Permiso::USUARIOS_GESTIONAR));
        Gate::define('portal-socio', fn (Usuario $usuario) => $usuario->esSocio() && $usuario->id_socio !== null);

        // Un token de un usuario dado de baja deja de servir en el pedido siguiente: la
        // API responde 401, aunque el token no haya vencido ni se haya revocado.
        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $esValido) => $esValido && (bool) $token->tokenable?->activo,
        );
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
