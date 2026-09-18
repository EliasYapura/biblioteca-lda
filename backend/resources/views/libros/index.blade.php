@extends('layouts.app')

@section('title', 'Gestión de Libros')

@section('actions')
    <a href="{{ route('libros.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Nuevo Libro
    </a>
@endsection

@section('content')
    @error('motivo')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('libros.index') }}" class="row g-3">
                <div class="col-md-10">
                    <input type="text" name="buscar" class="form-control" value="{{ $buscar }}"
                        placeholder="Buscar por ISBN, título o autor...">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                </div>
            </form>
            @if ($buscar !== '')
                <div class="mt-2">
                    <a href="{{ route('libros.index') }}" class="btn btn-sm btn-secondary">
                        <i class="bi bi-x-circle"></i> Limpiar búsqueda
                    </a>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Listado de Libros</h5>
        </div>
        <div class="card-body">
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
                    <tbody>
                        @forelse ($libros as $libro)
                            <tr>
                                <td>{{ $libro->isbn }}</td>
                                <td>
                                    <strong>{{ $libro->titulo }}</strong><br>
                                    <small class="text-muted">{{ $libro->edicion }}</small>
                                </td>
                                <td>{{ $libro->autor }}</td>
                                <td>{{ $libro->editorial }}</td>
                                <td><span class="badge bg-info">{{ $libro->disciplina }}</span></td>
                                <td class="text-center"><span class="badge bg-primary">{{ $libro->cantidad_ejemplares }}</span></td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $libro->disponibles_count > 0 ? 'success' : 'danger' }}">
                                        {{ $libro->disponibles_count }}
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="{{ route('libros.show', $libro) }}" class="btn btn-info" title="Ver detalles">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('libros.ejemplares.index', $libro) }}" class="btn btn-secondary" title="Gestionar ejemplares">
                                            <i class="bi bi-stack"></i>
                                        </a>
                                        <a href="{{ route('libros.edit', $libro) }}" class="btn btn-warning" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button type="button" class="btn btn-danger" title="Dar de baja"
                                            data-bs-toggle="modal" data-bs-target="#modalBaja"
                                            data-action="{{ route('libros.destroy', $libro) }}"
                                            data-nombre="{{ $libro->titulo }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    @if ($buscar !== '')
                                        No se encontraron libros con el criterio de búsqueda "{{ $buscar }}"
                                    @else
                                        No hay libros registrados
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $libros->links() }}
        </div>
    </div>

    @include('partials.modal-motivo', [
        'id' => 'modalBaja',
        'titulo' => 'Confirmar Baja de Libro',
        'pregunta' => '¿Está seguro que desea dar de baja el libro',
        'boton' => 'Confirmar Baja',
        'metodo' => 'DELETE',
    ])
@endsection
