@extends('layouts.app')

@section('title', 'Mis Reservas')
@section('permiso', 'cuenta.propia')

@push('scripts')
    @vite('resources/js/paginas/portal/reservas.js')
@endpush

@section('actions')
    {{-- Se muestra si la cuenta puede operar (estado_cuenta.resumen.puede_operar). --}}
    <a href="{{ route('portal.reservas.create') }}" class="btn btn-primary d-none" id="nueva-reserva">
        <i class="bi bi-calendar-plus"></i> Nueva Reserva
    </a>
@endsection

{{--
    Sin datos: resources/js/paginas/portal/reservas.js los pide a GET /api/v1/reservas con
    el token del socio, que sólo ve las suyas.
--}}
@section('content')
    @include('portal.partials.estado-cuenta')

    <div class="card mb-4">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="bi bi-hourglass-split"></i> Reservas pendientes</h5>
        </div>
        <div class="card-body" id="pendientes">
            <p class="text-muted mb-0" data-estado="cargando">Cargando…</p>
            <p class="text-muted mb-0 d-none" data-estado="vacio">Sin reservas pendientes.</p>
            <div class="table-responsive d-none" data-estado="datos">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Libro</th>
                            <th>Código Ejemplar</th>
                            <th>Fecha Inicio</th>
                            <th>Fecha Fin</th>
                            <th>Estado</th>
                            <th>Días Restantes</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody data-lista></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="bi bi-check-circle"></i> Reservas retiradas</h5>
        </div>
        <div class="card-body" id="ejecutadas">
            <p class="text-muted mb-0" data-estado="cargando">Cargando…</p>
            <p class="text-muted mb-0 d-none" data-estado="vacio">No hay reservas retiradas.</p>
            <div class="table-responsive d-none" data-estado="datos">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Libro</th>
                            <th>Código Ejemplar</th>
                            <th>Fecha Reserva (Inicio - Fin)</th>
                            <th>Fecha Retiro</th>
                        </tr>
                    </thead>
                    <tbody data-lista></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-x-circle"></i> Reservas canceladas</h5>
        </div>
        <div class="card-body" id="canceladas">
            <p class="text-muted mb-0" data-estado="cargando">Cargando…</p>
            <p class="text-muted mb-0 d-none" data-estado="vacio">No hay reservas canceladas.</p>
            <div class="table-responsive d-none" data-estado="datos">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Libro</th>
                            <th>Código Ejemplar</th>
                            <th>Fecha Reserva (Inicio - Fin)</th>
                            <th>Fecha Cancelación</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody data-lista></tbody>
                </table>
            </div>
        </div>
    </div>

    <template id="fila-pendiente">
        <tr>
            <td data-campo="libro.titulo"></td>
            <td><code data-campo="ejemplar.codigo_ejemplar"></code></td>
            <td data-campo="inicio"></td>
            <td data-campo="fin"></td>
            <td><span class="badge" data-estado-reserva></span></td>
            <td data-restantes></td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-danger"
                    data-bs-toggle="modal" data-bs-target="#modalCancelarReserva"
                    data-exito="Reserva cancelada. El ejemplar quedó disponible nuevamente.">
                    <i class="bi bi-x-circle"></i> Cancelar
                </button>
            </td>
        </tr>
    </template>

    <template id="fila-ejecutada">
        <tr>
            <td data-campo="libro.titulo"></td>
            <td><code data-campo="ejemplar.codigo_ejemplar"></code></td>
            <td data-campo="periodo"></td>
            <td data-campo="retiro"></td>
        </tr>
    </template>

    <template id="fila-cancelada">
        <tr>
            <td data-campo="libro.titulo"></td>
            <td><code data-campo="ejemplar.codigo_ejemplar"></code></td>
            <td data-campo="periodo"></td>
            <td data-campo="cancelacion"></td>
            <td data-campo="motivo_cancelacion"></td>
        </tr>
    </template>

    @include('partials.modal-motivo', [
        'id' => 'modalCancelarReserva',
        'titulo' => 'Cancelar reserva',
        'pregunta' => '¿Cancelar la reserva de',
        'boton' => 'Sí, cancelar la reserva',
        'cerrar' => 'Volver',
        'motivoOpcional' => true,
        'metodo' => 'POST',
        'api' => true,
    ])
@endsection
