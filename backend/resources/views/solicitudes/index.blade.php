@extends('layouts.app')

@section('title', 'Solicitudes de renovación')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-1">Solicitudes de renovación</h1>
            <p class="text-muted mb-0">
                Pedidos que los socios hacen desde la aplicación móvil. La renovación se
                aplica recién cuando se aprueba la solicitud.
            </p>
        </div>
    </div>

    @include('partials.alertas')

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link @if ($estado === \App\Models\SolicitudRenovacion::ESTADO_PENDIENTE) active @endif"
               href="{{ route('solicitudes.index') }}">
                Pendientes
                @if ($pendientes > 0)
                    <span class="badge bg-warning text-dark ms-1">{{ $pendientes }}</span>
                @endif
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link @if ($estado !== \App\Models\SolicitudRenovacion::ESTADO_PENDIENTE) active @endif"
               href="{{ route('solicitudes.index', ['estado' => 'resueltas']) }}">
                Resueltas
            </a>
        </li>
    </ul>

    @if ($solicitudes->isEmpty())
        <div class="alert alert-light border text-center py-4">
            <i class="bi bi-inbox fs-3 d-block mb-2 text-muted"></i>
            @if ($estado === \App\Models\SolicitudRenovacion::ESTADO_PENDIENTE)
                No hay solicitudes esperando resolución.
            @else
                Todavía no se resolvió ninguna solicitud.
            @endif
        </div>
    @else
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Socio</th>
                            <th>Libro</th>
                            <th>Vencimiento actual</th>
                            <th>Solicitada</th>
                            @if ($estado === \App\Models\SolicitudRenovacion::ESTADO_PENDIENTE)
                                <th class="text-end">Acciones</th>
                            @else
                                <th>Estado</th>
                                <th>Resuelta por</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($solicitudes as $solicitud)
                            @php $prestamo = $solicitud->prestamo; @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('socios.show', $solicitud->id_socio) }}">
                                        {{ $solicitud->socio->nombre_completo }}
                                    </a>
                                    <div class="small text-muted">DNI {{ $solicitud->socio->dni }}</div>
                                </td>
                                <td>
                                    {{ $prestamo->ejemplar->libro->titulo }}
                                    <div class="small text-muted">
                                        Ejemplar {{ $prestamo->ejemplar->codigo_ejemplar }}
                                    </div>
                                </td>
                                <td>
                                    {{ $prestamo->fecha_vencimiento->format('d/m/Y H:i') }}
                                    @if ($prestamo->estaVencido())
                                        <span class="badge bg-danger ms-1">Vencido</span>
                                    @endif
                                </td>
                                <td>{{ $solicitud->fecha_solicitud->format('d/m/Y H:i') }}</td>

                                @if ($estado === \App\Models\SolicitudRenovacion::ESTADO_PENDIENTE)
                                    <td class="text-end text-nowrap">
                                        <form method="POST" class="d-inline"
                                              action="{{ route('solicitudes.aprobar', $solicitud) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check-lg"></i> Aprobar
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#rechazo-{{ $solicitud->id_solicitud }}">
                                            <i class="bi bi-x-lg"></i> Rechazar
                                        </button>
                                    </td>
                                @else
                                    <td>
                                        <span class="badge {{ $solicitud->claseEstado() }}">
                                            {{ $solicitud->etiquetaEstado() }}
                                        </span>
                                        @if ($solicitud->motivo_resolucion)
                                            <div class="small text-muted">{{ $solicitud->motivo_resolucion }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $solicitud->usuarioResuelve?->nombre_usuario ?? '—' }}
                                        <div class="small text-muted">
                                            {{ $solicitud->fecha_resolucion?->format('d/m/Y H:i') }}
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">{{ $solicitudes->links() }}</div>

        {{-- Un modal por solicitud pendiente: el rechazo exige explicar el motivo. --}}
        @if ($estado === \App\Models\SolicitudRenovacion::ESTADO_PENDIENTE)
            @foreach ($solicitudes as $solicitud)
                <div class="modal fade" id="rechazo-{{ $solicitud->id_solicitud }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" action="{{ route('solicitudes.rechazar', $solicitud) }}">
                            @csrf
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Rechazar solicitud</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="mb-3">
                                        {{ $solicitud->socio->nombre_completo }} pidió renovar
                                        <strong>{{ $solicitud->prestamo->ejemplar->libro->titulo }}</strong>.
                                    </p>
                                    <label for="motivo-{{ $solicitud->id_solicitud }}" class="form-label">
                                        Motivo del rechazo
                                    </label>
                                    <textarea class="form-control" rows="3" required minlength="5"
                                              id="motivo-{{ $solicitud->id_solicitud }}"
                                              name="motivo">{{ old('motivo') }}</textarea>
                                    <div class="form-text">El socio lo va a ver en la aplicación.</div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        Cancelar
                                    </button>
                                    <button type="submit" class="btn btn-danger">Rechazar solicitud</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        @endif
    @endif
@endsection
