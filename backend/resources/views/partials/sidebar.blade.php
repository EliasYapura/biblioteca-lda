@php
    $usuario = auth()->user();
    $badgeRol = match ($usuario->rol) {
        'administrador' => 'bg-danger',
        'operador' => 'bg-warning text-dark',
        default => 'bg-info',
    };

    // Aviso de solicitudes de renovación esperando resolución. Es la forma en que el
    // personal se entera de los pedidos que llegan desde la aplicación móvil.
    $solicitudesPendientes = $usuario->esPersonal()
        ? \App\Models\SolicitudRenovacion::query()->pendientes()->count()
        : 0;
@endphp

<nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse p-0" style="min-height: 100vh;">
    <div class="position-sticky pt-3">
        <div class="text-light px-3 pb-3 border-bottom border-secondary">
            <h6 class="mb-1">{{ $usuario->nombre_usuario }}</h6>
            <span class="badge {{ $badgeRol }}">{{ ucfirst($usuario->rol) }}</span>
        </div>

        <ul class="nav flex-column px-2 mt-2">
            <li class="nav-item">
                <a class="nav-link text-light @if (request()->routeIs('dashboard')) active @endif" href="{{ route('dashboard') }}">
                    <i class="bi bi-house-door me-2"></i> Inicio
                </a>
            </li>

            @can('gestionar-biblioteca')
                <li class="nav-item">
                    <a class="nav-link text-light @if (request()->routeIs('socios.*')) active @endif" href="{{ route('socios.index') }}">
                        <i class="bi bi-people me-2"></i> Socios
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light @if (request()->routeIs('libros.*', 'ejemplares.*')) active @endif" href="{{ route('libros.index') }}">
                        <i class="bi bi-book me-2"></i> Libros
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light @if (request()->routeIs('prestamos.*')) active @endif" href="{{ route('prestamos.index') }}">
                        <i class="bi bi-arrow-left-right me-2"></i> Préstamos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light @if (request()->routeIs('reservas.*')) active @endif" href="{{ route('reservas.index') }}">
                        <i class="bi bi-calendar-check me-2"></i> Reservas
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light d-flex align-items-center @if (request()->routeIs('solicitudes.*')) active @endif" href="{{ route('solicitudes.index') }}">
                        <i class="bi bi-arrow-repeat me-2"></i> Renovaciones
                        @if ($solicitudesPendientes > 0)
                            <span class="badge bg-warning text-dark ms-auto">{{ $solicitudesPendientes }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light @if (request()->routeIs('informes.*')) active @endif" href="{{ route('informes.index') }}">
                        <i class="bi bi-file-earmark-text me-2"></i> Informes
                    </a>
                </li>
            @endcan

            @can('gestionar-usuarios')
                <li class="nav-item">
                    <a class="nav-link text-light @if (request()->routeIs('usuarios.*')) active @endif" href="{{ route('usuarios.index') }}">
                        <i class="bi bi-person-gear me-2"></i> Usuarios
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light @if (request()->routeIs('configuracion.*')) active @endif" href="{{ route('configuracion.edit') }}">
                        <i class="bi bi-sliders me-2"></i> Configuración
                    </a>
                </li>
            @endcan

            @can('portal-socio')
                <li class="nav-item">
                    <a class="nav-link text-light @if (request()->routeIs('portal.perfil*')) active @endif" href="{{ route('portal.perfil') }}">
                        <i class="bi bi-person me-2"></i> Mi Perfil
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light @if (request()->routeIs('portal.prestamos')) active @endif" href="{{ route('portal.prestamos') }}">
                        <i class="bi bi-book-half me-2"></i> Mis Préstamos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light @if (request()->routeIs('portal.reservas*')) active @endif" href="{{ route('portal.reservas.index') }}">
                        <i class="bi bi-calendar2 me-2"></i> Mis Reservas
                    </a>
                </li>
            @endcan

            <li class="nav-item mt-3">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-link text-danger border-0 bg-transparent w-100 text-start">
                        <i class="bi bi-box-arrow-right me-2"></i> Cerrar Sesión
                    </button>
                </form>
            </li>
        </ul>
    </div>
</nav>
