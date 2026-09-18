@extends('layouts.app')

@section('title', 'Gestión de Socios')

@section('actions')
    <a href="{{ route('socios.create') }}" class="btn btn-primary">
        <i class="bi bi-person-plus"></i> Nuevo Socio
    </a>
@endsection

@section('content')
    @error('motivo')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('socios.index') }}" class="row g-3">
                <div class="col-md-10">
                    <input type="text" name="buscar" class="form-control" value="{{ $buscar }}"
                        placeholder="Buscar por DNI, apellido o nombres...">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                </div>
            </form>
            @if ($buscar !== '')
                <div class="mt-2">
                    <a href="{{ route('socios.index') }}" class="btn btn-sm btn-secondary">
                        <i class="bi bi-x-circle"></i> Limpiar búsqueda
                    </a>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Listado de Socios</h5>
        </div>
        <div class="card-body">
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
                    <tbody>
                        @forelse ($socios as $socio)
                            <tr>
                                <td>{{ $socio->dni }}</td>
                                <td>{{ $socio->nombre_completo }}</td>
                                <td>
                                    <span class="badge bg-{{ $socio->tipo === 'alumno' ? 'primary' : 'success' }}">
                                        {{ ucfirst($socio->tipo) }}
                                    </span>
                                </td>
                                <td>{{ $socio->telefono }}</td>
                                <td>{{ $socio->correo }}</td>
                                <td>
                                    @if ($socio->sancionado)
                                        <span class="badge bg-danger">Sancionado</span>
                                    @else
                                        <span class="badge bg-success">Activo</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="{{ route('socios.show', $socio) }}" class="btn btn-info" title="Ver detalles">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('socios.edit', $socio) }}" class="btn btn-warning" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button type="button" class="btn btn-danger" title="Dar de baja"
                                            data-bs-toggle="modal" data-bs-target="#modalBaja"
                                            data-action="{{ route('socios.destroy', $socio) }}"
                                            data-nombre="{{ $socio->nombre_completo }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    @if ($buscar !== '')
                                        No se encontraron socios con el criterio de búsqueda "{{ $buscar }}"
                                    @else
                                        No hay socios registrados
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $socios->links() }}
        </div>
    </div>

    @include('partials.modal-motivo', [
        'id' => 'modalBaja',
        'titulo' => 'Confirmar Baja de Socio',
        'pregunta' => '¿Está seguro que desea dar de baja al socio',
        'boton' => 'Confirmar Baja',
        'metodo' => 'DELETE',
    ])
@endsection
