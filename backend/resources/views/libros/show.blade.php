@extends('layouts.app')

@section('title', 'Detalles del Libro')

@section('actions')
    <a href="{{ route('libros.edit', $libro) }}" class="btn btn-warning">
        <i class="bi bi-pencil"></i> Editar
    </a>
    <a href="{{ route('libros.ejemplares.index', $libro) }}" class="btn btn-success">
        <i class="bi bi-stack"></i> Gestionar Ejemplares
    </a>
    <a href="{{ route('libros.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
@endsection

@section('content')
    @php($disponibles = $libro->ejemplares->count())

    <div class="alert {{ $disponibles > 0 ? 'alert-success' : 'alert-warning' }} d-flex align-items-center" role="alert">
        <i class="bi bi-{{ $disponibles > 0 ? 'check-circle' : 'exclamation-triangle' }} me-2 fs-4"></i>
        <div>
            <strong>Disponibilidad:</strong>
            @if ($disponibles > 0)
                Hay {{ $disponibles }} ejemplar(es) disponible(s) para préstamo
            @else
                No hay ejemplares disponibles en este momento
            @endif
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-book me-2"></i>Identificación</h5>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Título</dt>
                <dd class="col-sm-9 fs-5 fw-bold">{{ $libro->titulo }}</dd>
                <dt class="col-sm-3">ISBN</dt>
                <dd class="col-sm-9 mb-0"><code class="fs-6">{{ $libro->isbn }}</code></dd>
            </dl>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="bi bi-person me-2"></i>Autoría y Publicación</h5>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Autor</dt>
                <dd class="col-sm-9"><i class="bi bi-pencil-square me-2"></i>{{ $libro->autor }}</dd>
                <dt class="col-sm-3">Editorial</dt>
                <dd class="col-sm-9"><i class="bi bi-building me-2"></i>{{ $libro->editorial }}</dd>
                <dt class="col-sm-3">Edición</dt>
                <dd class="col-sm-9">{{ $libro->edicion }}</dd>
                <dt class="col-sm-3">Disciplina</dt>
                <dd class="col-sm-9 mb-0"><span class="badge bg-info fs-6">{{ $libro->disciplina }}</span></dd>
            </dl>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-info text-dark">
            <h5 class="mb-0"><i class="bi bi-phone me-2"></i>Catálogo de la aplicación móvil</h5>
        </div>
        <div class="card-body">
            <div class="d-flex gap-4 flex-wrap flex-md-nowrap">
                @if ($libro->portada)
                    <img src="{{ route('api.catalogo.portada', $libro) }}" alt="Portada de {{ $libro->titulo }}"
                        class="rounded border flex-shrink-0" style="height: 160px; width: auto;">
                @endif
                <dl class="row mb-0 flex-grow-1">
                    <dt class="col-sm-3">Destacado</dt>
                    <dd class="col-sm-9">
                        @if ($libro->destacado)
                            <span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>Destacado</span>
                        @else
                            <span class="text-muted">No</span>
                        @endif
                    </dd>
                    <dt class="col-sm-3">Novedad</dt>
                    <dd class="col-sm-9">
                        @if ($esNovedad)
                            <span class="badge bg-success">Novedad</span>
                            <small class="text-muted ms-1">dado de alta hace menos de {{ $diasNovedad }} días</small>
                        @else
                            <span class="text-muted">No (el plazo es de {{ $diasNovedad }} días desde el alta)</span>
                        @endif
                    </dd>
                    <dt class="col-sm-3">Descripción</dt>
                    <dd class="col-sm-9 mb-0">
                        @if ($libro->descripcion)
                            <p class="mb-0" style="white-space: pre-line;">{{ $libro->descripcion }}</p>
                        @else
                            <span class="text-muted">Sin descripción</span>
                        @endif
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Estadísticas de Ejemplares</h5>
        </div>
        <div class="card-body">
            @include('ejemplares._estadisticas')
        </div>
    </div>

    @if ($disponibles > 0)
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-check-circle me-2"></i>Ejemplares Disponibles</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Observación</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($libro->ejemplares as $ejemplar)
                                <tr>
                                    <td><code>{{ $ejemplar->codigo_ejemplar }}</code></td>
                                    <td>{{ $ejemplar->observacion }}</td>
                                    <td><span class="badge bg-success">Disponible</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Información del Sistema</h5>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">ID de Libro</dt>
                <dd class="col-sm-9"><code>#{{ $libro->id_libro }}</code></dd>
                <dt class="col-sm-3">Fecha de Alta</dt>
                <dd class="col-sm-9"><i class="bi bi-calendar-check me-2"></i>{{ $libro->fecha_alta?->format('d/m/Y H:i') }}</dd>
                <dt class="col-sm-3">Estado en Sistema</dt>
                <dd class="col-sm-9 mb-0">
                    <span class="badge bg-{{ $libro->activo ? 'success' : 'danger' }}">{{ $libro->activo ? 'ACTIVO' : 'INACTIVO' }}</span>
                </dd>
            </dl>
        </div>
    </div>
@endsection
