{{--
    Menú lateral. No depende del usuario: lo arma resources/js/paginas/marco.js con la
    sesión de la pestaña. Cada opción indica el permiso que pide (App\Support\Permiso) y
    viene oculta hasta que se confirma que el usuario lo tiene.
--}}
@php
    $opciones = [
        ['permiso' => 'socios.gestionar', 'ruta' => 'socios.index', 'activa' => ['socios.*'], 'icono' => 'bi-people', 'texto' => 'Socios'],
        ['permiso' => 'libros.gestionar', 'ruta' => 'libros.index', 'activa' => ['libros.*', 'ejemplares.*'], 'icono' => 'bi-book', 'texto' => 'Libros'],
        ['permiso' => 'prestamos.gestionar', 'ruta' => 'prestamos.index', 'activa' => ['prestamos.*'], 'icono' => 'bi-arrow-left-right', 'texto' => 'Préstamos'],
        ['permiso' => 'reservas.gestionar', 'ruta' => 'reservas.index', 'activa' => ['reservas.*'], 'icono' => 'bi-calendar-check', 'texto' => 'Reservas'],
        ['permiso' => 'solicitudes.resolver', 'ruta' => 'solicitudes.index', 'activa' => ['solicitudes.*'], 'icono' => 'bi-arrow-repeat', 'texto' => 'Renovaciones', 'contador' => 'solicitudes'],
        ['permiso' => 'prestamos.gestionar', 'ruta' => 'informes.index', 'activa' => ['informes.*'], 'icono' => 'bi-file-earmark-text', 'texto' => 'Informes'],
        ['permiso' => 'usuarios.gestionar', 'ruta' => 'usuarios.index', 'activa' => ['usuarios.*'], 'icono' => 'bi-person-gear', 'texto' => 'Usuarios'],
        ['permiso' => 'configuracion.gestionar', 'ruta' => 'configuracion.edit', 'activa' => ['configuracion.*'], 'icono' => 'bi-sliders', 'texto' => 'Configuración'],
        ['permiso' => 'cuenta.propia', 'ruta' => 'portal.perfil', 'activa' => ['portal.perfil*'], 'icono' => 'bi-person', 'texto' => 'Mi Perfil'],
        ['permiso' => 'cuenta.propia', 'ruta' => 'portal.prestamos', 'activa' => ['portal.prestamos'], 'icono' => 'bi-book-half', 'texto' => 'Mis Préstamos'],
        ['permiso' => 'cuenta.propia', 'ruta' => 'portal.reservas.index', 'activa' => ['portal.reservas*'], 'icono' => 'bi-calendar2', 'texto' => 'Mis Reservas'],
    ];
@endphp

<nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse p-0" style="min-height: 100vh;">
    <div class="position-sticky pt-3">
        <div class="text-light px-3 pb-3 border-bottom border-secondary">
            <h6 class="mb-1" data-sesion="nombre">&nbsp;</h6>
            <span class="badge" data-sesion="rol"></span>
        </div>

        <ul class="nav flex-column px-2 mt-2">
            <li class="nav-item">
                <a class="nav-link text-light @if (request()->routeIs('dashboard')) active @endif" href="{{ route('dashboard') }}">
                    <i class="bi bi-house-door me-2"></i> Inicio
                </a>
            </li>

            @foreach ($opciones as $opcion)
                <li class="nav-item d-none" data-permiso="{{ $opcion['permiso'] }}">
                    <a class="nav-link text-light d-flex align-items-center @if (request()->routeIs(...$opcion['activa'])) active @endif"
                        href="{{ route($opcion['ruta']) }}">
                        <i class="bi {{ $opcion['icono'] }} me-2"></i> {{ $opcion['texto'] }}
                        @isset($opcion['contador'])
                            <span class="badge bg-warning text-dark ms-auto d-none" data-contador="{{ $opcion['contador'] }}"></span>
                        @endisset
                    </a>
                </li>
            @endforeach

            <li class="nav-item mt-3">
                {{-- marco.js cierra primero la sesión de la API (DELETE /sesiones/actual). --}}
                <form method="POST" action="{{ route('logout') }}" data-cerrar-sesion>
                    @csrf
                    <button type="submit" class="nav-link text-danger border-0 bg-transparent w-100 text-start">
                        <i class="bi bi-box-arrow-right me-2"></i> Cerrar Sesión
                    </button>
                </form>
            </li>
        </ul>
    </div>
</nav>
