@extends('layouts.app')

@section('title', 'Mis Reservas')

@section('actions')
    @if ($estado->puedeOperar)
        <a href="{{ route('portal.reservas.create') }}" class="btn btn-primary">
            <i class="bi bi-calendar-plus"></i> Nueva Reserva
        </a>
    @endif
@endsection

@section('content')
    @unless ($estado->puedeOperar)
        @include('portal.partials.estado-cuenta')
    @endunless

    <div class="card mb-4">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="bi bi-hourglass-split"></i> Reservas pendientes</h5>
        </div>
        <div class="card-body">
            @if ($pendientes->isEmpty())
                <p class="text-muted mb-0">No tiene reservas pendientes.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Libro</th>
                                <th>Código Ejemplar</th>
                                <th>Fecha Inicio</th>
                                <th>Fecha Fin</th>
                                <th>Estado</th>
                                <th>Días Restantes</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendientes as $reserva)
                                @php($dias = (int) today()->diffInDays($reserva->fecha_inicio, false))
                                <tr class="{{ $reserva->estaVencida() ? 'table-danger' : '' }}">
                                    <td>{{ $reserva->ejemplar->libro->titulo }}</td>
                                    <td><code>{{ $reserva->ejemplar->codigo_ejemplar }}</code></td>
                                    <td>{{ $reserva->fecha_inicio->format('d/m/Y') }}</td>
                                    <td>{{ $reserva->fecha_fin->format('d/m/Y') }}</td>
                                    <td>
                                        <span class="badge {{ $reserva->badge_estado }}">{{ $reserva->estaVencida() ? 'Vencida' : 'Pendiente' }}</span>
                                    </td>
                                    <td>
                                        @if ($dias > 0)
                                            Faltan {{ $dias }} día(s) para retirar
                                        @elseif ($dias === 0)
                                            <strong>Retirar hoy</strong>
                                        @else
                                            <span class="text-danger">No se retiró en fecha</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#modalCancelarReserva"
                                                data-action="{{ route('portal.reservas.cancelar', $reserva) }}"
                                                data-nombre="{{ $reserva->ejemplar->libro->titulo }}">
                                            <i class="bi bi-x-circle"></i> Cancelar
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="bi bi-check-circle"></i> Reservas retiradas</h5>
        </div>
        <div class="card-body">
            @if ($ejecutadas->isEmpty())
                <p class="text-muted mb-0">No hay reservas retiradas.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Libro</th>
                                <th>Código Ejemplar</th>
                                <th>Fecha Reserva (Inicio - Fin)</th>
                                <th>Fecha Retiro</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ejecutadas as $reserva)
                                <tr>
                                    <td>{{ $reserva->ejemplar->libro->titulo }}</td>
                                    <td><code>{{ $reserva->ejemplar->codigo_ejemplar }}</code></td>
                                    <td>{{ $reserva->fecha_inicio->format('d/m/Y') }} - {{ $reserva->fecha_fin->format('d/m/Y') }}</td>
                                    <td>{{ $reserva->fecha_retiro?->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-x-circle"></i> Reservas canceladas</h5>
        </div>
        <div class="card-body">
            @if ($canceladas->isEmpty())
                <p class="text-muted mb-0">No hay reservas canceladas.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Libro</th>
                                <th>Código Ejemplar</th>
                                <th>Fecha Reserva (Inicio - Fin)</th>
                                <th>Fecha Cancelación</th>
                                <th>Motivo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($canceladas as $reserva)
                                <tr>
                                    <td>{{ $reserva->ejemplar->libro->titulo }}</td>
                                    <td><code>{{ $reserva->ejemplar->codigo_ejemplar }}</code></td>
                                    <td>{{ $reserva->fecha_inicio->format('d/m/Y') }} - {{ $reserva->fecha_fin->format('d/m/Y') }}</td>
                                    <td>{{ $reserva->fecha_cancelacion?->format('d/m/Y H:i') }}</td>
                                    <td>{{ $reserva->motivo_cancelacion }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    @include('partials.modal-motivo', [
        'id' => 'modalCancelarReserva',
        'titulo' => 'Cancelar reserva',
        'pregunta' => '¿Desea cancelar su reserva de',
        'boton' => 'Sí, cancelar la reserva',
        'cerrar' => 'Volver',
        'motivoOpcional' => true,
    ])
@endsection
