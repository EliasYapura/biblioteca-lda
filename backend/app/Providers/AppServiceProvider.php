<?php

namespace App\Providers;

use App\Models\Usuario;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
    }
}
