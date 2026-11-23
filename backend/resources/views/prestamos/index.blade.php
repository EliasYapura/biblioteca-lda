@extends('layouts.app')

@section('title', 'Gestión de Préstamos')
@section('permiso', 'prestamos.gestionar')

@push('scripts')
    @vite('resources/js/paginas/prestamos/listado.js')
@endpush

@section('actions')
    <a href="{{ route('prestamos.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Nuevo Préstamo
    </a>
@endsection

{{-- Sin datos: resources/js/paginas/prestamos/listado.js los pide a GET /api/v1/prestamos?estado=. --}}
@section('content')
    <ul class="nav nav-pills mb-3" id="filtros">
        @foreach (['activos' => 'Activos', 'vencidos' => 'Vencidos', 'devueltos' => 'Devueltos', 'todos' => 'Todos'] as $clave => $etiqueta)
            <li class="nav-item">
                <a class="nav-link" data-filtro="{{ $clave }}" href="{{ route('prestamos.index', ['filtro' => $clave]) }}">{{ $etiqueta }}</a>
            </li>
        @endforeach
    </ul>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Préstamos <span id="titulo-filtro"></span></h5>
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
                            <th>Tipo</th>
                            <th>Fecha Retiro</th>
                            <th>Vencimiento</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody data-estado="datos" class="d-none" data-lista></tbody>
                    <tbody data-estado="cargando">
                        <tr><td colspan="9" class="text-center text-muted">Cargando…</td></tr>
                    </tbody>
                    <tbody data-estado="vacio" class="d-none">
                        <tr><td colspan="9" class="text-center text-muted">No hay préstamos que mostrar para este filtro</td></tr>
                    </tbody>
                </table>
            </div>

            <div data-paginacion></div>
        </div>
    </div>

    <template id="fila-prestamo">
        <tr>
            <td data-campo="socio_nombre"></td>
            <td data-campo="socio.dni"></td>
            <td>
                <strong data-campo="libro.titulo"></strong><br>
                <small class="text-muted" data-campo="libro.autor"></small>
            </td>
            <td><code data-campo="ejemplar.codigo_ejemplar"></code></td>
            <td><span class="badge" data-tipo data-campo="tipo_etiqueta"></span></td>
            <td data-campo="retiro"></td>
            <td>
                <span data-campo="vencimiento"></span>
                <span class="d-none" data-plazo><br><small data-campo="plazo"></small></span>
            </td>
            <td>
                <span class="badge" data-estado-prestamo></span>
                <span class="d-none" data-si="renovado"><br><small class="text-info">Renovado</small></span>
            </td>
            <td>
                <div class="btn-group btn-group-sm" role="group">
                    <a data-href="{{ url('prestamos') }}/{id_prestamo}/devolucion" class="btn btn-success d-none" title="Devolver" data-devolver>
                        <i class="bi bi-box-arrow-in-down"></i>
                    </a>
                    <button type="button" class="btn btn-info d-none" title="Renovar" data-renovar
                        data-bs-toggle="modal" data-bs-target="#modalRenovar">
                        <i class="bi bi-arrow-repeat"></i>
                    </button>
                    <a data-href="{{ url('prestamos') }}/{id_prestamo}" class="btn btn-secondary" title="Ver detalles">
                        <i class="bi bi-eye"></i>
                    </a>
                </div>
            </td>
        </tr>
    </template>

    @include('prestamos._modal-renovar')
@endsection
