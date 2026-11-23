@extends('layouts.app')

@section('title', 'Gestión de Reservas')
@section('permiso', 'reservas.gestionar')

@push('scripts')
    @vite('resources/js/paginas/reservas/listado.js')
@endpush

@section('actions')
    <a href="{{ route('reservas.create') }}" class="btn btn-primary">
        <i class="bi bi-calendar-plus"></i> Nueva Reserva
    </a>
@endsection

{{-- Sin datos: resources/js/paginas/reservas/listado.js los pide a GET /api/v1/reservas?estado=. --}}
@section('content')
    <ul class="nav nav-pills mb-3" id="filtros">
        @foreach (['pendientes' => 'Pendientes', 'vencidas' => 'Vencidas', 'ejecutadas' => 'Ejecutadas', 'canceladas' => 'Canceladas', 'todas' => 'Todas'] as $clave => $etiqueta)
            <li class="nav-item">
                <a class="nav-link" data-filtro="{{ $clave }}" href="{{ route('reservas.index', ['filtro' => $clave]) }}">{{ $etiqueta }}</a>
            </li>
        @endforeach
    </ul>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Reservas <span id="titulo-filtro"></span></h5>
        </div>
        <div class="card-body" id="listado">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Socio</th>
                            <th>DNI</th>
                            <th>Libro</th>
                            <th>Ejemplar</th>
                            <th>Fecha Inicio</th>
                            <th>Fecha Fin</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody data-estado="datos" class="d-none" data-lista></tbody>
                    <tbody data-estado="cargando">
                        <tr><td colspan="8" class="text-center text-muted">Cargando…</td></tr>
                    </tbody>
                    <tbody data-estado="vacio" class="d-none">
                        <tr><td colspan="8" class="text-center text-muted">No hay reservas que mostrar para este filtro</td></tr>
                    </tbody>
                </table>
            </div>

            <div data-paginacion></div>
        </div>
    </div>

    <template id="fila-reserva">
        <tr>
            <td data-campo="socio_nombre"></td>
            <td data-campo="socio.dni"></td>
            <td>
                <strong data-campo="libro.titulo"></strong><br>
                <small class="text-muted" data-campo="libro.autor"></small>
            </td>
            <td><code data-campo="ejemplar.codigo_ejemplar"></code></td>
            <td>
                <span data-campo="inicio"></span>
                <span class="d-none" data-plazo><br><small data-campo="plazo"></small></span>
            </td>
            <td data-campo="fin"></td>
            <td>
                <span class="badge" data-estado-reserva></span>
                <span class="d-none" data-si="fecha_retiro"><br><small class="text-muted">Retirado: <span data-campo="retiro"></span></small></span>
                <span class="d-none" data-si="fecha_cancelacion"><br><small class="text-muted" data-campo="cancelacion"></small></span>
            </td>
            <td>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-success d-none" title="Retirar (convertir en préstamo)" data-pendiente
                        data-bs-toggle="modal" data-bs-target="#modalRetirar">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                    <button type="button" class="btn btn-danger d-none" title="Cancelar reserva" data-pendiente
                        data-bs-toggle="modal" data-bs-target="#modalCancelar" data-exito="Reserva cancelada correctamente.">
                        <i class="bi bi-x-circle"></i>
                    </button>
                    <a data-href="{{ url('reservas') }}/{id_reserva}" class="btn btn-secondary" title="Ver detalles">
                        <i class="bi bi-eye"></i>
                    </a>
                </div>
            </td>
        </tr>
    </template>

    @include('reservas._modales')
@endsection
