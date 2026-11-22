@extends('layouts.app')

@section('title', 'Gestión de Libros')
@section('permiso', 'libros.gestionar')

@push('scripts')
    @vite('resources/js/paginas/libros/listado.js')
@endpush

@section('actions')
    <a href="{{ route('libros.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Nuevo Libro
    </a>
@endsection

{{-- Sin datos: resources/js/paginas/libros/listado.js los pide a GET /api/v1/libros. --}}
@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('libros.index') }}" class="row g-3" id="form-busqueda">
                <div class="col-md-10">
                    <input type="text" name="buscar" class="form-control" placeholder="Buscar por ISBN, título o autor...">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                </div>
            </form>
            <div class="mt-2 d-none" id="limpiar-busqueda">
                <a href="{{ route('libros.index') }}" class="btn btn-sm btn-secondary">
                    <i class="bi bi-x-circle"></i> Limpiar búsqueda
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Listado de Libros</h5>
        </div>
        <div class="card-body" id="listado">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ISBN</th>
                            <th>Título</th>
                            <th>Autor</th>
                            <th>Editorial</th>
                            <th>Disciplina</th>
                            <th class="text-center">Ejemplares</th>
                            <th class="text-center">Disponibles</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody data-estado="datos" class="d-none" data-lista></tbody>
                    <tbody data-estado="cargando">
                        <tr><td colspan="8" class="text-center text-muted">Cargando…</td></tr>
                    </tbody>
                    <tbody data-estado="vacio" class="d-none">
                        <tr><td colspan="8" class="text-center text-muted" data-mensaje-vacio></td></tr>
                    </tbody>
                </table>
            </div>

            <div data-paginacion></div>
        </div>
    </div>

    <template id="fila-libro">
        <tr>
            <td data-campo="isbn"></td>
            <td>
                <strong data-campo="titulo"></strong><br>
                <small class="text-muted" data-campo="edicion"></small>
            </td>
            <td data-campo="autor"></td>
            <td data-campo="editorial"></td>
            <td><span class="badge bg-info" data-campo="disciplina"></span></td>
            <td class="text-center"><span class="badge bg-primary" data-campo="total_ejemplares"></span></td>
            <td class="text-center"><span class="badge" data-campo="ejemplares_disponibles" data-disponibles></span></td>
            <td>
                <div class="btn-group btn-group-sm" role="group">
                    <a data-href="{{ url('libros') }}/{id_libro}" class="btn btn-info" title="Ver detalles">
                        <i class="bi bi-eye"></i>
                    </a>
                    <a data-href="{{ url('libros') }}/{id_libro}/ejemplares" class="btn btn-secondary" title="Gestionar ejemplares">
                        <i class="bi bi-stack"></i>
                    </a>
                    <a data-href="{{ url('libros') }}/{id_libro}/edit" class="btn btn-warning" title="Editar">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <button type="button" class="btn btn-danger" title="Dar de baja"
                        data-bs-toggle="modal" data-bs-target="#modalBaja" data-exito="Libro dado de baja exitosamente.">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    </template>

    @include('partials.modal-motivo', [
        'id' => 'modalBaja',
        'titulo' => 'Confirmar Baja de Libro',
        'pregunta' => '¿Dar de baja el libro',
        'boton' => 'Confirmar Baja',
        'metodo' => 'DELETE',
        'api' => true,
    ])
@endsection
