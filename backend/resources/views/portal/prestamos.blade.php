@extends('layouts.app')

@section('title', 'Mis Préstamos')
@section('permiso', 'cuenta.propia')

@push('scripts')
    @vite('resources/js/paginas/portal/prestamos.js')
@endpush

{{--
    Sin datos: resources/js/paginas/portal/prestamos.js los pide a la API con el token del
    socio, que sólo ve lo suyo: GET /cuenta, /prestamos (activos y devueltos) y
    /solicitudes-renovacion.
--}}
@section('content')
    @include('portal.partials.estado-cuenta')

    <div class="card mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between">
            <h5 class="mb-0"><i class="bi bi-book-half"></i> Préstamos activos</h5>
            <span class="badge bg-light text-dark"><span data-campo="cantidad_activos">…</span> de 3</span>
        </div>
        <div class="card-body" id="activos">
            <p class="text-muted mb-0" data-estado="cargando">Cargando…</p>
            <p class="text-muted mb-0 d-none" data-estado="vacio">Sin préstamos activos.</p>
            <div class="d-none" data-estado="datos">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Libro</th>
                                <th>Código Ejemplar</th>
                                <th>Tipo</th>
                                <th>Fecha Retiro</th>
                                <th>Vence</th>
                                <th>Estado</th>
                                <th>Renovado</th>
                                <th class="text-end">Renovación</th>
                            </tr>
                        </thead>
                        <tbody data-lista></tbody>
                    </table>
                </div>
                <p class="small text-muted mb-0">
                    <i class="bi bi-info-circle"></i> Los préstamos vencen a las 18:00. Una devolución fuera de término genera una sanción.
                    La renovación se pide desde acá y la aprueba la biblioteca; se puede renovar una sola vez, antes del vencimiento.
                </p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Historial (últimos 50)</h5>
        </div>
        <div class="card-body" id="historial">
            <p class="text-muted mb-0" data-estado="cargando">Cargando…</p>
            <p class="text-muted mb-0 d-none" data-estado="vacio">Todavía no hay préstamos devueltos.</p>
            <div class="table-responsive d-none" data-estado="datos">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Libro</th>
                            <th>Código Ejemplar</th>
                            <th>Tipo</th>
                            <th>Retiro</th>
                            <th>Vencimiento</th>
                            <th>Devolución</th>
                            <th>Renovado</th>
                        </tr>
                    </thead>
                    <tbody data-lista></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mt-4 d-none" id="solicitudes">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-arrow-repeat"></i> Mis solicitudes de renovación</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Libro</th>
                            <th>Solicitada</th>
                            <th>Estado</th>
                            <th>Respuesta de la biblioteca</th>
                        </tr>
                    </thead>
                    <tbody data-lista></tbody>
                </table>
            </div>
        </div>
    </div>

    <template id="fila-activo">
        <tr>
            <td>
                <strong data-campo="libro.titulo"></strong><br>
                <small class="text-muted" data-campo="libro.autor"></small>
            </td>
            <td><code data-campo="ejemplar.codigo_ejemplar"></code></td>
            <td data-campo="tipo_etiqueta"></td>
            <td data-campo="retiro"></td>
            <td data-campo="vence"></td>
            <td><span class="badge" data-estado-prestamo></span></td>
            <td data-campo="renovado_texto"></td>
            <td class="text-end">
                <span class="d-none" data-solicitada>
                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Solicitada</span>
                    <span class="small text-muted d-block" data-campo="solicitada_el"></span>
                </span>
                <span class="small text-muted d-none" data-motivo></span>
                <button type="button" class="btn btn-sm btn-outline-primary d-none" data-solicitar>
                    <i class="bi bi-arrow-repeat"></i> Solicitar renovación
                </button>
            </td>
        </tr>
    </template>

    <template id="fila-devuelto">
        <tr>
            <td data-campo="libro.titulo"></td>
            <td><code data-campo="ejemplar.codigo_ejemplar"></code></td>
            <td data-campo="tipo_etiqueta"></td>
            <td data-campo="retiro"></td>
            <td data-campo="vencimiento"></td>
            <td>
                <span data-campo="devolucion"></span>
                <span class="badge bg-danger d-none" data-si="dias_retraso">con retraso</span>
            </td>
            <td data-campo="renovado_texto"></td>
        </tr>
    </template>

    <template id="fila-solicitud">
        <tr>
            <td data-campo="prestamo.libro.titulo"></td>
            <td data-campo="solicitada"></td>
            <td><span class="badge" data-estado-solicitud></span></td>
            <td>
                <span data-campo="respuesta"></span>
                <div class="small text-muted" data-campo="resuelta"></div>
            </td>
        </tr>
    </template>
@endsection
