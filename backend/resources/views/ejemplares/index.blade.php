@extends('layouts.app')

@section('title', 'Gestión de Ejemplares')

@section('actions')
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevo">
        <i class="bi bi-plus-circle"></i> Nuevo Ejemplar
    </button>
    <a href="{{ route('libros.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
@endsection

@section('content')
    @if ($errors->hasAny(['codigo_ejemplar', 'observacion', 'motivo']))
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->only(['codigo_ejemplar', 'observacion', 'motivo']) as $mensaje)
                    <li>{{ $mensaje }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-3 bg-light">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="mb-1"><i class="bi bi-book"></i> {{ $libro->titulo }}</h5>
                    <p class="mb-0">
                        <strong>Autor:</strong> {{ $libro->autor }} |
                        <strong>ISBN:</strong> {{ $libro->isbn }} |
                        <strong>Editorial:</strong> {{ $libro->editorial }}
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="{{ route('libros.show', $libro) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i> Ver libro
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="mb-3">
        @include('ejemplares._estadisticas')
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Listado de Ejemplares</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Estado</th>
                            <th>Observación</th>
                            <th>Fecha Alta</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ejemplares as $ejemplar)
                            <tr>
                                <td><code>{{ $ejemplar->codigo_ejemplar }}</code></td>
                                <td><span class="badge {{ $ejemplar->badge_estado }}">{{ ucfirst(str_replace('_', ' ', $ejemplar->estado)) }}</span></td>
                                <td>{{ $ejemplar->observacion }}</td>
                                <td>{{ $ejemplar->fecha_alta?->format('d/m/Y') }}</td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-warning" title="Editar observación"
                                            data-bs-toggle="modal" data-bs-target="#modalEditar"
                                            data-editar-action="{{ route('ejemplares.update', $ejemplar) }}"
                                            data-codigo="{{ $ejemplar->codigo_ejemplar }}"
                                            data-observacion="{{ $ejemplar->observacion }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        @if ($ejemplar->estado === 'disponible')
                                            <button type="button" class="btn btn-danger" title="Dar de baja"
                                                data-bs-toggle="modal" data-bs-target="#modalBaja"
                                                data-action="{{ route('ejemplares.destroy', $ejemplar) }}"
                                                data-nombre="{{ $ejemplar->codigo_ejemplar }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-secondary" disabled title="No se puede dar de baja (no disponible)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    No hay ejemplares registrados para este libro.<br>
                                    <button type="button" class="btn btn-primary btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#modalNuevo">
                                        <i class="bi bi-plus-circle"></i> Crear primer ejemplar
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal: nuevo ejemplar --}}
    <div class="modal fade" id="modalNuevo" tabindex="-1" aria-labelledby="modalNuevoTitulo" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalNuevoTitulo">Nuevo Ejemplar</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form method="POST" action="{{ route('libros.ejemplares.store', $libro) }}">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="codigo_ejemplar" class="form-label">Código del Ejemplar *</label>
                            <input type="text" class="form-control" id="codigo_ejemplar" name="codigo_ejemplar" maxlength="50" required
                                value="{{ old('codigo_ejemplar') }}" placeholder="{{ $libro->isbn }}-{{ str_pad($ejemplares->count() + 1, 3, '0', STR_PAD_LEFT) }}">
                            <small class="text-muted">Debe ser único en todo el sistema.</small>
                        </div>
                        <div class="mb-3">
                            <label for="observacion_nuevo" class="form-label">Observación *</label>
                            <textarea class="form-control" id="observacion_nuevo" name="observacion" rows="3" maxlength="1000" required
                                placeholder="Estado físico del ejemplar...">{{ old('observacion') }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal: editar observación --}}
    <div class="modal fade" id="modalEditar" tabindex="-1" aria-labelledby="modalEditarTitulo" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="modalEditarTitulo">Editar Ejemplar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form method="POST" action="#" id="formEditar">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Código del Ejemplar</label>
                            <input type="text" class="form-control" id="codigo_editar" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="observacion_editar" class="form-label">Observación *</label>
                            <textarea class="form-control" id="observacion_editar" name="observacion" rows="3" maxlength="1000" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('partials.modal-motivo', [
        'id' => 'modalBaja',
        'titulo' => 'Confirmar Baja de Ejemplar',
        'pregunta' => '¿Está seguro que desea dar de baja el ejemplar',
        'boton' => 'Confirmar Baja',
        'metodo' => 'DELETE',
    ])
@endsection

@push('scripts')
    <script>
        document.getElementById('modalEditar').addEventListener('show.bs.modal', function (event) {
            const boton = event.relatedTarget;
            document.getElementById('formEditar').action = boton.dataset.editarAction;
            document.getElementById('codigo_editar').value = boton.dataset.codigo;
            document.getElementById('observacion_editar').value = boton.dataset.observacion;
        });

        @if ($errors->hasAny(['codigo_ejemplar', 'observacion']) && old('codigo_ejemplar') !== null)
            document.addEventListener('DOMContentLoaded', function () {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalNuevo')).show();
            });
        @endif
    </script>
@endpush
