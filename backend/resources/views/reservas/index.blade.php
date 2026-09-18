@extends('layouts.app')

@section('title', 'Gestión de Reservas')

@section('actions')
    <a href="{{ route('reservas.create') }}" class="btn btn-primary">
        <i class="bi bi-calendar-plus"></i> Nueva Reserva
    </a>
@endsection

@section('content')
    @error('motivo')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <ul class="nav nav-pills mb-3">
        @foreach ($filtros as $clave => $etiqueta)
            <li class="nav-item">
                <a class="nav-link @if ($filtro === $clave) active @endif" href="{{ route('reservas.index', ['filtro' => $clave]) }}">
                    {{ $etiqueta }}
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Reservas {{ mb_strtolower($filtros[$filtro]) }}</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Socio</th>
                            <th>DNI</th>
                            <th>Libro</th>
                            <th>Ejemplar</th>
                            <th>Fecha Inicio</th>
                            <th>Fecha Fin</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reservas as $reserva)
                            @php($vencida = $reserva->estaVencida())
                            <tr class="{{ $vencida ? 'table-danger' : '' }}">
                                <td>{{ $reserva->socio->nombre_completo }}</td>
                                <td>{{ $reserva->socio->dni }}</td>
                                <td>
                                    <strong>{{ $reserva->ejemplar->libro->titulo }}</strong><br>
                                    <small class="text-muted">{{ $reserva->ejemplar->libro->autor }}</small>
                                </td>
                                <td><code>{{ $reserva->ejemplar->codigo_ejemplar }}</code></td>
                                <td>
                                    {{ $reserva->fecha_inicio->format('d/m/Y') }}
                                    @if ($reserva->estaPendiente())
                                        <br>
                                        @php($dias = (int) abs(today()->diffInDays($reserva->fecha_inicio)))
                                        @if ($vencida)
                                            <small class="text-danger fw-bold">Vencida hace {{ $dias }} día(s)</small>
                                        @else
                                            <small class="text-muted">{{ $dias === 0 ? 'Hoy' : "En {$dias} día(s)" }}</small>
                                        @endif
                                    @endif
                                </td>
                                <td>{{ $reserva->fecha_fin->format('d/m/Y') }}</td>
                                <td>
                                    <span class="badge {{ $reserva->badge_estado }}">{{ $vencida ? 'VENCIDA' : ucfirst($reserva->estado) }}</span>
                                    @if ($reserva->fecha_retiro)
                                        <br><small class="text-muted">Retirado: {{ $reserva->fecha_retiro->format('d/m/Y H:i') }}</small>
                                    @elseif ($reserva->fecha_cancelacion)
                                        <br><small class="text-muted">{{ $reserva->fecha_cancelacion->format('d/m/Y H:i') }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        @if ($reserva->estaPendiente())
                                            <form method="POST" action="{{ route('reservas.ejecutar', $reserva) }}"
                                                onsubmit="return confirm('¿Confirma que el socio retira el libro? La reserva se convertirá en préstamo.');">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm rounded-end-0" title="Retirar (convertir en préstamo)">
                                                    <i class="bi bi-box-arrow-right"></i>
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-danger" title="Cancelar reserva"
                                                data-bs-toggle="modal" data-bs-target="#modalCancelar"
                                                data-action="{{ route('reservas.cancelar', $reserva) }}"
                                                data-nombre="{{ $reserva->socio->nombre_completo }} - {{ $reserva->ejemplar->libro->titulo }}">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        @endif
                                        <a href="{{ route('reservas.show', $reserva) }}" class="btn btn-secondary" title="Ver detalles">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">No hay reservas que mostrar para este filtro</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $reservas->links() }}
        </div>
    </div>

    @include('partials.modal-motivo', [
        'id' => 'modalCancelar',
        'titulo' => 'Cancelar Reserva',
        'pregunta' => '¿Está seguro que desea cancelar la reserva',
        'boton' => 'Confirmar Cancelación',
    ])
@endsection
