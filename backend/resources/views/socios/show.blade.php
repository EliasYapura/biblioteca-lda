@extends('layouts.app')

@section('title', 'Detalles del Socio')
@section('permiso', 'socios.gestionar')

@push('scripts')
    @vite('resources/js/paginas/socios/ficha.js')
@endpush

@section('actions')
    <a href="{{ route('socios.edit', $idSocio) }}" class="btn btn-warning">
        <i class="bi bi-pencil"></i> Editar
    </a>
    <a href="{{ route('socios.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
@endsection

{{-- Sin datos: resources/js/paginas/socios/ficha.js los pide a GET /api/v1/socios/{id}. --}}
@section('content')
    <div id="ficha" data-id-socio="{{ $idSocio }}">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="d-none" data-estado="datos">
            {{-- Estado de sanción y suspensión --}}
            <div class="alert d-flex align-items-center justify-content-between flex-wrap gap-2" role="alert" id="estado-socio">
                <div class="d-flex align-items-center">
                    <i class="bi me-2 fs-4"></i>
                    <div>
                        <strong>Estado:</strong> <span data-estado-titulo></span>
                        <div class="small" data-estado-detalle></div>
                    </div>
                </div>

                <button type="button" class="btn btn-light border-danger text-danger d-none" id="levantar-sancion"
                    data-bs-toggle="modal" data-bs-target="#modalLevantarSancion"
                    data-ruta="/socios/{{ $idSocio }}/sancion" data-exito="La sanción del socio fue levantada.">
                    <i class="bi bi-unlock"></i> Levantar sanción
                </button>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-person-circle me-2"></i>Datos Personales</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Apellido</dt>
                        <dd class="col-sm-9" data-campo="apellido"></dd>
                        <dt class="col-sm-3">Nombres</dt>
                        <dd class="col-sm-9" data-campo="nombres"></dd>
                        <dt class="col-sm-3">DNI</dt>
                        <dd class="col-sm-9"><i class="bi bi-credit-card me-2"></i><span data-campo="dni"></span></dd>
                        <dt class="col-sm-3">Teléfono</dt>
                        <dd class="col-sm-9"><i class="bi bi-telephone me-2"></i><span data-campo="telefono"></span></dd>
                        <dt class="col-sm-3">Correo Electrónico</dt>
                        <dd class="col-sm-9 mb-0"><i class="bi bi-envelope me-2"></i><span data-campo="correo"></span></dd>
                    </dl>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-house me-2"></i>Domicilio</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Dirección</dt>
                        <dd class="col-sm-9"><i class="bi bi-geo-alt me-2"></i><span data-campo="domicilio"></span></dd>
                        <dt class="col-sm-3">Localidad</dt>
                        <dd class="col-sm-9" data-campo="localidad"></dd>
                        <dt class="col-sm-3">Provincia</dt>
                        <dd class="col-sm-9 mb-0" data-campo="provincia"></dd>
                    </dl>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-person-badge me-2"></i>Información Académica</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Tipo de Socio</dt>
                        <dd class="col-sm-9">
                            <span class="badge fs-6" data-tipo>
                                <i class="bi me-1"></i><span data-campo="tipo_etiqueta"></span>
                            </span>
                        </dd>
                        <dt class="col-sm-3" data-campo="etiqueta_carreras"></dt>
                        <dd class="col-sm-9 mb-0" style="white-space: pre-line;" data-campo="carreras_o_materias"></dd>
                    </dl>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-card-image me-2"></i>Imágenes del DNI</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach (['frente' => 'DNI Frente', 'dorso' => 'DNI Dorso'] as $lado => $etiqueta)
                            <div class="col-md-6 text-center" data-lado="{{ $lado }}">
                                <div class="fw-semibold mb-2">{{ $etiqueta }}</div>
                                <div class="d-none" data-con-imagen>
                                    <a target="_blank" rel="noopener">
                                        <img alt="{{ $etiqueta }}" class="img-thumbnail" style="max-height: 250px;">
                                    </a>
                                    <p class="text-muted small mt-2"><i class="bi bi-zoom-in"></i> Clic para ver en tamaño completo</p>
                                </div>
                                <div class="alert alert-secondary d-none" data-sin-imagen><i class="bi bi-image"></i> Sin imagen</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="bi bi-shield-exclamation me-2"></i>Historial de Sanciones</h5>
                </div>
                <div class="card-body" id="historial">
                    <p class="text-muted mb-0 d-none" data-estado="vacio">No hay movimientos de sanción registrados.</p>
                    <div class="table-responsive d-none" data-estado="datos">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Acción</th>
                                    <th>Usuario</th>
                                    <th>Motivo</th>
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
                        <dt class="col-sm-3">ID de Socio</dt>
                        <dd class="col-sm-9"><code>#<span data-campo="id_socio"></span></code></dd>
                        <dt class="col-sm-3">Fecha de Alta</dt>
                        <dd class="col-sm-9"><i class="bi bi-calendar-check me-2"></i><span data-campo="alta"></span></dd>
                        <dt class="col-sm-3">Estado en Sistema</dt>
                        <dd class="col-sm-9 mb-0"><span class="badge" data-activo></span></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <template id="fila-sancion">
        <tr>
            <td data-campo="fecha_formateada"></td>
            <td><span class="badge" data-campo="accion_etiqueta" data-accion></span></td>
            <td data-campo="usuario"></td>
            <td data-campo="motivo"></td>
        </tr>
    </template>

    @include('partials.modal-motivo', [
        'id' => 'modalLevantarSancion',
        'titulo' => 'Levantar Sanción',
        'pregunta' => 'Se levantará la sanción del socio',
        'boton' => 'Levantar sanción',
        'metodo' => 'DELETE',
        'color' => 'success',
        'api' => true,
    ])
@endsection
