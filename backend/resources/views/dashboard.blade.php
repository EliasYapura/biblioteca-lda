@extends('layouts.app')

@section('title', 'Dashboard - Sistema de Biblioteca')

@push('scripts')
    @vite('resources/js/paginas/inicio.js')
@endpush

{{--
    Página de inicio de todos los roles. No trae datos: resources/js/paginas/inicio.js los
    pide a la API según los permisos de la sesión (el personal, GET /panel; el socio,
    GET /cuenta) y muestra la sección que corresponde.
--}}
@section('content')
    {{-- ===================== Personal ===================== --}}
    <section class="d-none" data-permiso="panel.consultar" id="panel-personal">
        <div class="row g-4">
            @foreach ([
                ['campo' => 'socios_activos', 'titulo' => 'Socios', 'pie' => 'Registrados', 'color' => 'bg-primary'],
                ['campo' => 'libros_activos', 'titulo' => 'Libros', 'pie' => 'En catálogo', 'color' => 'bg-success'],
                ['campo' => 'prestamos_activos', 'titulo' => 'Préstamos', 'pie' => 'Activos', 'color' => 'bg-warning'],
                ['campo' => 'prestamos_vencidos', 'titulo' => 'Vencidos', 'pie' => 'Sin devolver', 'color' => 'bg-danger'],
            ] as $indicador)
                <div class="col-md-3">
                    <div class="card text-white {{ $indicador['color'] }}">
                        <div class="card-body">
                            <h5 class="card-title">{{ $indicador['titulo'] }}</h5>
                            <p class="card-text display-6" data-campo="{{ $indicador['campo'] }}">…</p>
                            <small>{{ $indicador['pie'] }}</small>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Accesos Rápidos</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="{{ route('socios.create') }}" class="btn btn-outline-primary d-none" data-permiso="socios.gestionar">
                                <i class="bi bi-person-plus"></i> Nuevo Socio
                            </a>
                            <a href="{{ route('libros.create') }}" class="btn btn-outline-success d-none" data-permiso="libros.gestionar">
                                <i class="bi bi-book"></i> Nuevo Libro
                            </a>
                            <a href="{{ route('prestamos.create') }}" class="btn btn-outline-warning d-none" data-permiso="prestamos.gestionar">
                                <i class="bi bi-arrow-right"></i> Registrar Préstamo
                            </a>
                            <a href="{{ route('reservas.create') }}" class="btn btn-outline-info d-none" data-permiso="reservas.gestionar">
                                <i class="bi bi-calendar-plus"></i> Nueva Reserva
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Préstamos que vencen hoy</h5>
                    </div>
                    <div class="card-body" id="vencen-hoy">
                        <p class="text-muted mb-0" data-estado="cargando">Cargando…</p>
                        <p class="text-muted mb-0 d-none" data-estado="vacio">No hay préstamos que venzan hoy.</p>
                        <div class="list-group d-none" data-estado="datos" data-lista></div>
                    </div>
                </div>
            </div>
        </div>

        <template id="fila-vence-hoy">
            <a data-href="{{ url('prestamos') }}/{id_prestamo}" class="list-group-item list-group-item-action">
                <div class="d-flex w-100 justify-content-between">
                    <h6 class="mb-1" data-campo="libro.titulo"></h6>
                    <small data-campo="hora"></small>
                </div>
                <p class="mb-1">
                    <small><i class="bi bi-person"></i> <span data-campo="socio"></span></small>
                </p>
                <small class="text-muted">Código: <span data-campo="ejemplar.codigo_ejemplar"></span></small>
            </a>
        </template>
    </section>

    {{-- ===================== Socio ===================== --}}
    <section class="d-none" data-permiso="cuenta.propia" id="panel-socio">
        <div class="row g-4">
            <div class="col-md-12">
                <div class="alert alert-info">
                    <h4 class="alert-heading">¡Bienvenido/a, <span data-sesion="nombre"></span>!</h4>
                    <p class="mb-0">Desde aquí se consultan el perfil, los préstamos activos y el historial de reservas.</p>
                </div>
            </div>

            {{-- El mismo aviso que portal/partials/estado-cuenta, con el resumen de GET /cuenta. --}}
            <div class="col-md-12 d-none" id="estado-cuenta">
                <div class="alert d-flex gap-2" role="status">
                    <i class="bi flex-shrink-0"></i>
                    <div>
                        <strong data-campo="titulo"></strong><br>
                        <span data-campo="detalle"></span>
                    </div>
                </div>
            </div>

            @foreach ([
                ['ruta' => 'portal.prestamos', 'icono' => 'bi-book text-primary', 'titulo' => 'Mis Préstamos', 'texto' => 'Consultar los libros prestados', 'boton' => 'btn-primary'],
                ['ruta' => 'portal.reservas.index', 'icono' => 'bi-calendar-check text-success', 'titulo' => 'Mis Reservas', 'texto' => 'Consultar las reservas', 'boton' => 'btn-success'],
                ['ruta' => 'portal.perfil', 'icono' => 'bi-person text-info', 'titulo' => 'Mi Perfil', 'texto' => 'Consultar los datos personales', 'boton' => 'btn-info'],
            ] as $acceso)
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="bi {{ $acceso['icono'] }} display-1"></i>
                            <h5 class="card-title mt-3">{{ $acceso['titulo'] }}</h5>
                            <p class="card-text">{{ $acceso['texto'] }}</p>
                            <a href="{{ route($acceso['ruta']) }}" class="btn {{ $acceso['boton'] }}">Ver</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endsection
