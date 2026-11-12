@extends('layouts.app')

@section('title', 'Mis Préstamos')

@section('content')
    @unless ($estado->puedeOperar)
        @include('portal.partials.estado-cuenta')
    @endunless

    <div class="card mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between">
            <h5 class="mb-0"><i class="bi bi-book-half"></i> Préstamos activos</h5>
            <span class="badge bg-light text-dark">{{ $activos->count() }} de 3</span>
        </div>
        <div class="card-body">
            @if ($activos->isEmpty())
                <p class="text-muted mb-0">No tiene préstamos activos.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Libro</th>
                                <th>Código Ejemplar</th>
                                <th>Tipo</th>
                                <th>Fecha Retiro</th>
                                <th>Vence</th>
                                <th>Estado</th>
                                <th>Renovado</th>
                                <th class="text-end">Renovación</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activos as $prestamo)
                                @php($vencido = $prestamo->estaVencido())
                                @php($solicitud = $prestamo->solicitudesRenovacion->firstWhere('estado', \App\Models\SolicitudRenovacion::ESTADO_PENDIENTE))
                                @php($motivoNoRenovable = $motivosNoRenovable[$prestamo->id_prestamo])
                                <tr class="{{ $vencido ? 'table-danger' : '' }}">
                                    <td>
                                        <strong>{{ $prestamo->ejemplar->libro->titulo }}</strong><br>
                                        <small class="text-muted">{{ $prestamo->ejemplar->libro->autor }}</small>
                                    </td>
                                    <td><code>{{ $prestamo->ejemplar->codigo_ejemplar }}</code></td>
                                    <td>{{ $prestamo->tipo === 'sala' ? 'Sala' : 'Normal' }}</td>
                                    <td>{{ $prestamo->fecha_retiro->format('d/m/Y') }}</td>
                                    <td>{{ \App\Support\DiasHabiles::formatear($prestamo->fecha_vencimiento) }}</td>
                                    <td>
                                        @if ($vencido)
                                            <span class="badge bg-danger">Vencido ({{ $prestamo->diasRetraso() }} día/s)</span>
                                        @else
                                            <span class="badge bg-success">En término</span>
                                        @endif
                                    </td>
                                    <td>{{ $prestamo->renovado ? 'Sí' : 'No' }}</td>
                                    <td class="text-end">
                                        @if ($solicitud)
                                            <span class="badge bg-warning text-dark">
                                                <i class="bi bi-hourglass-split"></i> Solicitada
                                            </span>
                                            <div class="small text-muted">
                                                {{ $solicitud->fecha_solicitud->format('d/m/Y H:i') }}
                                            </div>
                                        @elseif ($motivoNoRenovable)
                                            <span class="small text-muted">{{ $motivoNoRenovable }}</span>
                                        @else
                                            <form method="POST"
                                                  action="{{ route('portal.prestamos.renovacion.solicitar', $prestamo) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-arrow-repeat"></i> Solicitar renovación
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mb-0">
                    <i class="bi bi-info-circle"></i> Los préstamos vencen a las 18:00. Una devolución fuera de término genera una sanción.
                    La renovación se pide desde acá y la aprueba la biblioteca; se puede renovar una sola vez, antes del vencimiento.
                </p>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Historial (últimos 50)</h5>
        </div>
        <div class="card-body">
            @if ($historial->isEmpty())
                <p class="text-muted mb-0">Todavía no tiene préstamos devueltos.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Libro</th>
                                <th>Código Ejemplar</th>
                                <th>Tipo</th>
                                <th>Retiro</th>
                                <th>Vencimiento</th>
                                <th>Devolución</th>
                                <th>Renovado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($historial as $prestamo)
                                <tr>
                                    <td>{{ $prestamo->ejemplar->libro->titulo }}</td>
                                    <td><code>{{ $prestamo->ejemplar->codigo_ejemplar }}</code></td>
                                    <td>{{ $prestamo->tipo === 'sala' ? 'Sala' : 'Normal' }}</td>
                                    <td>{{ $prestamo->fecha_retiro->format('d/m/Y') }}</td>
                                    <td>{{ $prestamo->fecha_vencimiento->format('d/m/Y H:i') }}</td>
                                    <td>
                                        {{ $prestamo->fecha_devolucion?->format('d/m/Y H:i') }}
                                        @if ($prestamo->diasRetraso() > 0)
                                            <span class="badge bg-danger">con retraso</span>
                                        @endif
                                    </td>
                                    <td>{{ $prestamo->renovado ? 'Sí' : 'No' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    @if ($solicitudes->isNotEmpty())
        <div class="card mt-4">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="bi bi-arrow-repeat"></i> Mis solicitudes de renovación</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Libro</th>
                                <th>Solicitada</th>
                                <th>Estado</th>
                                <th>Respuesta de la biblioteca</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($solicitudes as $solicitud)
                                <tr>
                                    <td>{{ $solicitud->prestamo->ejemplar->libro->titulo }}</td>
                                    <td>{{ $solicitud->fecha_solicitud->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <span class="badge {{ $solicitud->claseEstado() }}">
                                            {{ $solicitud->etiquetaEstado() }}
                                        </span>
                                    </td>
                                    <td>
                                        {{ $solicitud->motivo_resolucion ?? '—' }}
                                        @if ($solicitud->fecha_resolucion)
                                            <div class="small text-muted">
                                                {{ $solicitud->fecha_resolucion->format('d/m/Y H:i') }}
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
