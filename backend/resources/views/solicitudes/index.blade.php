@extends('layouts.app')

@section('title', 'Solicitudes de renovación')
@section('permiso', 'solicitudes.resolver')

@push('scripts')
    @vite('resources/js/paginas/solicitudes/bandeja.js')
@endpush

{{--
    Sin datos: resources/js/paginas/solicitudes/bandeja.js los pide a
    GET /api/v1/solicitudes-renovacion y resuelve con aprobación o rechazo por la API.
--}}
@section('content')
    <p class="text-muted mb-3">
        Pedidos que los socios hacen desde la aplicación móvil. La renovación se
        aplica recién cuando se aprueba la solicitud.
    </p>

    <ul class="nav nav-tabs mb-3" id="pestanas">
        <li class="nav-item">
            <a class="nav-link" data-pestana="pendiente" href="{{ route('solicitudes.index') }}">
                Pendientes
                {{-- Lo completa marco.js, igual que el contador del menú. --}}
                <span class="badge bg-warning text-dark ms-1 d-none" data-contador="solicitudes"></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-pestana="resueltas" href="{{ route('solicitudes.index', ['estado' => 'resueltas']) }}">
                Resueltas
            </a>
        </li>
    </ul>

    <div id="bandeja">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="alert alert-light border text-center py-4 d-none" data-estado="vacio">
            <i class="bi bi-inbox fs-3 d-block mb-2 text-muted"></i>
            <span data-mensaje-vacio></span>
        </div>

        <div class="d-none" data-estado="datos">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Socio</th>
                                <th>Libro</th>
                                <th>Vencimiento actual</th>
                                <th>Solicitada</th>
                                <th class="text-end" data-columna="pendiente">Acciones</th>
                                <th data-columna="resueltas">Estado</th>
                                <th data-columna="resueltas">Resuelta por</th>
                            </tr>
                        </thead>
                        <tbody data-lista></tbody>
                    </table>
                </div>
            </div>

            <div data-paginacion></div>
        </div>
    </div>

    <template id="fila-solicitud">
        <tr>
            <td>
                <a data-href="{{ url('socios') }}/{id_socio}" data-campo="socio_nombre"></a>
                <div class="small text-muted">DNI <span data-campo="prestamo.socio.dni"></span></div>
            </td>
            <td>
                <span data-campo="prestamo.libro.titulo"></span>
                <div class="small text-muted">Ejemplar <span data-campo="prestamo.ejemplar.codigo_ejemplar"></span></div>
            </td>
            <td>
                <span data-campo="vencimiento"></span>
                <span class="badge bg-danger ms-1 d-none" data-si="prestamo.vencido">Vencido</span>
            </td>
            <td data-campo="solicitada"></td>
            <td class="text-end text-nowrap" data-columna="pendiente">
                <button type="button" class="btn btn-sm btn-success" data-aprobar>
                    <i class="bi bi-check-lg"></i> Aprobar
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger"
                    data-bs-toggle="modal" data-bs-target="#modalRechazo" data-exito="Solicitud rechazada. El socio verá el motivo en la aplicación.">
                    <i class="bi bi-x-lg"></i> Rechazar
                </button>
            </td>
            <td data-columna="resueltas">
                <span class="badge" data-estado-solicitud></span>
                <div class="small text-muted d-none" data-si="motivo_resolucion" data-campo="motivo_resolucion"></div>
            </td>
            <td data-columna="resueltas">
                <span data-campo="resuelta_por_texto"></span>
                <div class="small text-muted" data-campo="resuelta"></div>
            </td>
        </tr>
    </template>

    {{-- El rechazo exige explicar el motivo: el socio lo va a ver en la aplicación. --}}
    @include('partials.modal-motivo', [
        'id' => 'modalRechazo',
        'titulo' => 'Rechazar solicitud',
        'pregunta' => 'Rechazar la solicitud de renovación de',
        'boton' => 'Rechazar solicitud',
        'metodo' => 'POST',
        'api' => true,
    ])
@endsection
