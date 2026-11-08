@extends('layouts.app')

@section('title', 'Detalles del Socio')

@section('actions')
    <a href="{{ route('socios.edit', $socio) }}" class="btn btn-warning">
        <i class="bi bi-pencil"></i> Editar
    </a>
    <a href="{{ route('socios.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
@endsection

@section('content')
    @error('motivo')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    {{-- Estado de sanción y suspensión --}}
    @php
        $suspendido = $socio->suspensionVigente();
        $sanciones = $socio->sancionesVigentes();
        $tope = \App\Models\Socio::SANCIONES_PARA_SUSPENDER;
        $claseEstado = $suspendido ? 'alert-danger' : ($socio->sancionado ? 'alert-warning' : 'alert-success');
    @endphp

    <div class="alert {{ $claseEstado }} d-flex align-items-center justify-content-between flex-wrap gap-2" role="alert">
        <div class="d-flex align-items-center">
            <i class="bi bi-{{ $suspendido ? 'slash-circle' : ($socio->sancionado ? 'exclamation-triangle' : 'check-circle') }} me-2 fs-4"></i>
            <div>
                <strong>Estado:</strong>
                @if ($suspendido)
                    Cuenta SUSPENDIDA hasta el {{ $socio->suspendido_hasta->format('d/m/Y') }}
                    ({{ $socio->diasDeSuspensionRestantes() }} día/s)
                    <div class="small">
                        Acumuló {{ $tope }} sanciones. La suspensión termina sola al cumplirse el plazo.
                    </div>
                @elseif ($socio->sancionado)
                    Socio SANCIONADO - No puede realizar préstamos ni reservas
                    <div class="small">
                        Sanciones acumuladas: {{ $sanciones }} de {{ $tope }}.
                        Al llegar a {{ $tope }} la cuenta queda suspendida.
                    </div>
                @else
                    Socio activo y habilitado para realizar operaciones
                @endif
            </div>
        </div>

        @if ($socio->sancionado || $suspendido)
            @can('gestionar-biblioteca')
                <button type="button" class="btn btn-light border-danger text-danger"
                    data-bs-toggle="modal" data-bs-target="#modalLevantarSancion">
                    <i class="bi bi-unlock"></i> Levantar sanción
                </button>
            @endcan
        @endif
    </div>

    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-person-circle me-2"></i>Datos Personales</h5>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Apellido</dt>
                <dd class="col-sm-9">{{ $socio->apellido }}</dd>
                <dt class="col-sm-3">Nombres</dt>
                <dd class="col-sm-9">{{ $socio->nombres }}</dd>
                <dt class="col-sm-3">DNI</dt>
                <dd class="col-sm-9"><i class="bi bi-credit-card me-2"></i>{{ $socio->dni }}</dd>
                <dt class="col-sm-3">Teléfono</dt>
                <dd class="col-sm-9"><i class="bi bi-telephone me-2"></i>{{ $socio->telefono }}</dd>
                <dt class="col-sm-3">Correo Electrónico</dt>
                <dd class="col-sm-9 mb-0"><i class="bi bi-envelope me-2"></i>{{ $socio->correo }}</dd>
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
                <dd class="col-sm-9"><i class="bi bi-geo-alt me-2"></i>{{ $socio->domicilio }}</dd>
                <dt class="col-sm-3">Localidad</dt>
                <dd class="col-sm-9">{{ $socio->localidad }}</dd>
                <dt class="col-sm-3">Provincia</dt>
                <dd class="col-sm-9 mb-0">{{ $socio->provincia }}</dd>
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
                    <span class="badge bg-{{ $socio->tipo === 'alumno' ? 'primary' : 'success' }} fs-6">
                        <i class="bi bi-{{ $socio->tipo === 'alumno' ? 'book' : 'mortarboard' }} me-1"></i>
                        {{ ucfirst($socio->tipo) }}
                    </span>
                </dd>
                <dt class="col-sm-3">{{ $socio->tipo === 'alumno' ? 'Carreras' : 'Materias a cargo' }}</dt>
                <dd class="col-sm-9 mb-0" style="white-space: pre-line;">{{ $socio->carreras_o_materias }}</dd>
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
                    <div class="col-md-6 text-center">
                        <div class="fw-semibold mb-2">{{ $etiqueta }}</div>
                        @if ($socio->{"dni_{$lado}_imagen"})
                            <a href="{{ route('socios.dni', [$socio, $lado]) }}" target="_blank" rel="noopener">
                                <img src="{{ route('socios.dni', [$socio, $lado]) }}" alt="{{ $etiqueta }}"
                                    class="img-thumbnail" style="max-height: 250px;">
                            </a>
                            <p class="text-muted small mt-2"><i class="bi bi-zoom-in"></i> Haga clic para ver en tamaño completo</p>
                        @else
                            <div class="alert alert-secondary"><i class="bi bi-image"></i> Sin imagen</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-danger text-white">
            <h5 class="mb-0"><i class="bi bi-shield-exclamation me-2"></i>Historial de Sanciones</h5>
        </div>
        <div class="card-body">
            @if ($socio->auditoriaSanciones->isEmpty())
                <p class="text-muted mb-0">No hay movimientos de sanción registrados.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Acción</th>
                                <th>Usuario</th>
                                <th>Motivo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($socio->auditoriaSanciones as $registro)
                                <tr>
                                    <td>{{ $registro->fecha_hora?->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <span class="badge bg-{{ $registro->accion === 'aplicada' ? 'danger' : 'success' }}">
                                            {{ ucfirst($registro->accion) }}
                                        </span>
                                    </td>
                                    <td>{{ $registro->usuario?->nombre_usuario }}</td>
                                    <td>{{ $registro->motivo }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Información del Sistema</h5>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">ID de Socio</dt>
                <dd class="col-sm-9"><code>#{{ $socio->id_socio }}</code></dd>
                <dt class="col-sm-3">Fecha de Alta</dt>
                <dd class="col-sm-9"><i class="bi bi-calendar-check me-2"></i>{{ $socio->fecha_alta?->format('d/m/Y H:i') }}</dd>
                <dt class="col-sm-3">Estado en Sistema</dt>
                <dd class="col-sm-9 mb-0">
                    <span class="badge bg-{{ $socio->activo ? 'success' : 'danger' }}">{{ $socio->activo ? 'ACTIVO' : 'INACTIVO' }}</span>
                </dd>
            </dl>
        </div>
    </div>

    @if ($socio->sancionado || $socio->suspensionVigente())
        @can('gestionar-biblioteca')
            @include('partials.modal-motivo', [
                'id' => 'modalLevantarSancion',
                'titulo' => 'Levantar Sanción',
                'pregunta' => 'Se levantará la sanción del socio',
                'nombre' => $socio->nombre_completo,
                'boton' => 'Levantar sanción',
                'metodo' => 'DELETE',
                'color' => 'success',
                'action' => route('socios.sancion.destroy', $socio),
            ])
        @endcan
    @endif
@endsection
