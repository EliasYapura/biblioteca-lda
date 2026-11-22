@extends('layouts.app')

@section('title', 'Detalles del Libro')
@section('permiso', 'libros.gestionar')

@push('scripts')
    @vite('resources/js/paginas/libros/ficha.js')
@endpush

@section('actions')
    <a href="{{ route('libros.edit', $idLibro) }}" class="btn btn-warning">
        <i class="bi bi-pencil"></i> Editar
    </a>
    <a href="{{ route('libros.ejemplares.index', $idLibro) }}" class="btn btn-success">
        <i class="bi bi-stack"></i> Gestionar Ejemplares
    </a>
    <a href="{{ route('libros.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
@endsection

{{--
    Sin datos: resources/js/paginas/libros/ficha.js los pide a GET /api/v1/libros/{id} y
    GET /api/v1/libros/{id}/ejemplares.
--}}
@section('content')
    <div id="ficha" data-id-libro="{{ $idLibro }}">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="d-none" data-estado="datos">
            <div class="alert d-flex align-items-center" role="alert" id="disponibilidad">
                <i class="bi me-2 fs-4"></i>
                <div><strong>Disponibilidad:</strong> <span data-texto></span></div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-book me-2"></i>Identificación</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Título</dt>
                        <dd class="col-sm-9 fs-5 fw-bold" data-campo="titulo"></dd>
                        <dt class="col-sm-3">ISBN</dt>
                        <dd class="col-sm-9 mb-0"><code class="fs-6" data-campo="isbn"></code></dd>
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
                        <dd class="col-sm-9"><i class="bi bi-pencil-square me-2"></i><span data-campo="autor"></span></dd>
                        <dt class="col-sm-3">Editorial</dt>
                        <dd class="col-sm-9"><i class="bi bi-building me-2"></i><span data-campo="editorial"></span></dd>
                        <dt class="col-sm-3">Edición</dt>
                        <dd class="col-sm-9" data-campo="edicion"></dd>
                        <dt class="col-sm-3">Disciplina</dt>
                        <dd class="col-sm-9 mb-0"><span class="badge bg-info fs-6" data-campo="disciplina"></span></dd>
                    </dl>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-info text-dark">
                    <h5 class="mb-0"><i class="bi bi-phone me-2"></i>Catálogo de la aplicación móvil</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex gap-4 flex-wrap flex-md-nowrap">
                        {{-- La portada es pública (GET /api/v1/catalogo/libros/{id}/portada): no hace falta el token. --}}
                        <img alt="Portada" class="rounded border flex-shrink-0 d-none" style="height: 160px; width: auto;" id="portada">
                        <dl class="row mb-0 flex-grow-1">
                            <dt class="col-sm-3">Destacado</dt>
                            <dd class="col-sm-9">
                                <span class="badge bg-warning text-dark d-none" data-si="destacado"><i class="bi bi-star-fill me-1"></i>Destacado</span>
                                <span class="text-muted d-none" data-no="destacado">No</span>
                            </dd>
                            <dt class="col-sm-3">Novedad</dt>
                            <dd class="col-sm-9">
                                <span class="d-none" data-si="es_novedad">
                                    <span class="badge bg-success">Novedad</span>
                                    <small class="text-muted ms-1">dado de alta hace menos de <span data-campo="novedad_dias"></span> días</small>
                                </span>
                                <span class="text-muted d-none" data-no="es_novedad">No (el plazo es de <span data-campo="novedad_dias"></span> días desde el alta)</span>
                            </dd>
                            <dt class="col-sm-3">Descripción</dt>
                            <dd class="col-sm-9 mb-0">
                                <p class="mb-0 d-none" style="white-space: pre-line;" data-campo="descripcion" data-si="descripcion"></p>
                                <span class="text-muted d-none" data-no="descripcion">Sin descripción</span>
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

            <div class="card mb-4 d-none" id="disponibles">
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
                            <tbody data-lista></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Información del Sistema</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">ID de Libro</dt>
                        <dd class="col-sm-9"><code>#<span data-campo="id_libro"></span></code></dd>
                        <dt class="col-sm-3">Fecha de Alta</dt>
                        <dd class="col-sm-9"><i class="bi bi-calendar-check me-2"></i><span data-campo="alta"></span></dd>
                        <dt class="col-sm-3">Estado en Sistema</dt>
                        <dd class="col-sm-9 mb-0"><span class="badge" data-activo></span></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <template id="fila-disponible">
        <tr>
            <td><code data-campo="codigo_ejemplar"></code></td>
            <td data-campo="observacion"></td>
            <td><span class="badge bg-success">Disponible</span></td>
        </tr>
    </template>
@endsection
