@extends('layouts.app')

@section('title', 'Gestión de Socios')
@section('permiso', 'socios.gestionar')

@push('scripts')
    @vite('resources/js/paginas/socios/listado.js')
@endpush

@section('actions')
    <a href="{{ route('socios.create') }}" class="btn btn-primary">
        <i class="bi bi-person-plus"></i> Nuevo Socio
    </a>
@endsection

{{-- Sin datos: resources/js/paginas/socios/listado.js los pide a GET /api/v1/socios. --}}
@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('socios.index') }}" class="row g-3" id="form-busqueda">
                <div class="col-md-10">
                    <input type="text" name="buscar" class="form-control"
                        placeholder="Buscar por DNI, apellido o nombres...">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                </div>
            </form>
            <div class="mt-2 d-none" id="limpiar-busqueda">
                <a href="{{ route('socios.index') }}" class="btn btn-sm btn-secondary">
                    <i class="bi bi-x-circle"></i> Limpiar búsqueda
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Listado de Socios</h5>
        </div>
        <div class="card-body" id="listado">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>DNI</th>
                            <th>Apellido y Nombres</th>
                            <th>Tipo</th>
                            <th>Teléfono</th>
                            <th>Correo</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody data-estado="datos" class="d-none" data-lista></tbody>
                    <tbody data-estado="cargando">
                        <tr><td colspan="7" class="text-center text-muted">Cargando…</td></tr>
                    </tbody>
                    <tbody data-estado="vacio" class="d-none">
                        <tr><td colspan="7" class="text-center text-muted" data-mensaje-vacio></td></tr>
                    </tbody>
                </table>
            </div>

            <div data-paginacion></div>
        </div>
    </div>

    <template id="fila-socio">
        <tr>
            <td data-campo="dni"></td>
            <td data-campo="nombre_completo"></td>
            <td><span class="badge" data-campo="tipo_etiqueta" data-tipo></span></td>
            <td data-campo="telefono"></td>
            <td data-campo="correo"></td>
            <td><span class="badge" data-estado-socio></span></td>
            <td>
                <div class="btn-group btn-group-sm" role="group">
                    <a data-href="{{ url('socios') }}/{id_socio}" class="btn btn-info" title="Ver detalles">
                        <i class="bi bi-eye"></i>
                    </a>
                    <a data-href="{{ url('socios') }}/{id_socio}/edit" class="btn btn-warning" title="Editar">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <button type="button" class="btn btn-danger" title="Dar de baja"
                        data-bs-toggle="modal" data-bs-target="#modalBaja" data-exito="Socio dado de baja exitosamente.">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    </template>

    @include('partials.modal-motivo', [
        'id' => 'modalBaja',
        'titulo' => 'Confirmar Baja de Socio',
        'pregunta' => '¿Dar de baja al socio',
        'boton' => 'Confirmar Baja',
        'metodo' => 'DELETE',
        'api' => true,
    ])
@endsection
