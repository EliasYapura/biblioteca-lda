@extends('layouts.app')

@section('title', 'Gestión de Ejemplares')
@section('permiso', 'libros.gestionar')

@push('scripts')
    @vite('resources/js/paginas/libros/ejemplares.js')
@endpush

@section('actions')
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevo">
        <i class="bi bi-plus-circle"></i> Nuevo Ejemplar
    </button>
    <a href="{{ route('libros.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
@endsection

{{--
    Sin datos: resources/js/paginas/libros/ejemplares.js los pide a GET /api/v1/libros/{id}
    y GET /api/v1/libros/{id}/ejemplares.
--}}
@section('content')
    <div id="pagina-ejemplares" data-id-libro="{{ $idLibro }}">
        <div class="card mb-3 bg-light" id="libro">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="mb-1"><i class="bi bi-book"></i> <span data-campo="titulo">Cargando…</span></h5>
                        <p class="mb-0">
                            <strong>Autor:</strong> <span data-campo="autor"></span> |
                            <strong>ISBN:</strong> <span data-campo="isbn"></span> |
                            <strong>Editorial:</strong> <span data-campo="editorial"></span>
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <a href="{{ route('libros.show', $idLibro) }}" class="btn btn-sm btn-outline-primary">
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
            <div class="card-body" id="listado">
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
                        <tbody data-estado="datos" class="d-none" data-lista></tbody>
                        <tbody data-estado="cargando">
                            <tr><td colspan="5" class="text-center text-muted">Cargando…</td></tr>
                        </tbody>
                        <tbody data-estado="vacio" class="d-none">
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    No hay ejemplares registrados para este libro.<br>
                                    <button type="button" class="btn btn-primary btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#modalNuevo">
                                        <i class="bi bi-plus-circle"></i> Crear primer ejemplar
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <template id="fila-ejemplar">
        <tr>
            <td><code data-campo="codigo_ejemplar"></code></td>
            <td><span class="badge" data-campo="estado_etiqueta" data-estado-ejemplar></span></td>
            <td data-campo="observacion"></td>
            <td data-campo="alta"></td>
            <td>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-warning" title="Editar observación"
                        data-bs-toggle="modal" data-bs-target="#modalEditar">
                        <i class="bi bi-pencil"></i>
                    </button>
                    {{-- Sólo un ejemplar disponible se puede dar de baja (la API responde 409 si no). --}}
                    <button type="button" class="btn btn-danger d-none" title="Dar de baja" data-baja
                        data-bs-toggle="modal" data-bs-target="#modalBaja" data-exito="Ejemplar dado de baja exitosamente.">
                        <i class="bi bi-trash"></i>
                    </button>
                    <button type="button" class="btn btn-secondary d-none" disabled title="No se puede dar de baja (no disponible)" data-sin-baja>
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    </template>

    {{-- Modal: nuevo ejemplar (POST /api/v1/libros/{id}/ejemplares) --}}
    <div class="modal fade" id="modalNuevo" tabindex="-1" aria-labelledby="modalNuevoTitulo" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalNuevoTitulo">Nuevo Ejemplar</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form id="form-nuevo" novalidate>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="codigo_ejemplar" class="form-label">Código del Ejemplar *</label>
                            <input type="text" class="form-control" id="codigo_ejemplar" name="codigo_ejemplar" maxlength="50" required>
                            <small class="text-muted">Debe ser único en todo el sistema.</small>
                        </div>
                        <div class="mb-3">
                            <label for="observacion_nuevo" class="form-label">Observación *</label>
                            <textarea class="form-control" id="observacion_nuevo" name="observacion" rows="3" maxlength="1000" required
                                placeholder="Estado físico del ejemplar..."></textarea>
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

    {{-- Modal: editar observación (PATCH /api/v1/ejemplares/{id}) --}}
    <div class="modal fade" id="modalEditar" tabindex="-1" aria-labelledby="modalEditarTitulo" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="modalEditarTitulo">Editar Ejemplar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form id="form-editar" novalidate>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="codigo_editar">Código del Ejemplar</label>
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
        'pregunta' => '¿Dar de baja el ejemplar',
        'boton' => 'Confirmar Baja',
        'metodo' => 'DELETE',
        'api' => true,
    ])
@endsection
