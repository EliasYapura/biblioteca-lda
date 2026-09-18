@extends('layouts.app')

@section('title', 'Detalle de la Reserva')

@section('actions')
    @if ($reserva->estaPendiente())
        <form method="POST" action="{{ route('reservas.ejecutar', $reserva) }}"
            onsubmit="return confirm('¿Confirma que el socio retira el libro? La reserva se convertirá en préstamo.');">
            @csrf
            <button type="submit" class="btn btn-success"><i class="bi bi-box-arrow-right"></i> Retirar libro</button>
        </form>
        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalCancelar">
            <i class="bi bi-x-circle"></i> Cancelar reserva
        </button>
    @endif
    <a href="{{ route('reservas.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    @error('motivo')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div class="alert {{ $reserva->estaVencida() ? 'alert-danger' : ($reserva->estaPendiente() ? 'alert-warning' : 'alert-secondary') }}">
        <strong>Estado:</strong>
        <span class="badge {{ $reserva->badge_estado }}">{{ $reserva->estaVencida() ? 'VENCIDA' : ucfirst($reserva->estado) }}</span>
        @if ($reserva->estaVencida())
            — La fecha de retiro ya pasó y el libro no fue retirado.
        @endif
    </div>

    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-calendar-check me-2"></i>Reserva #{{ $reserva->id_reserva }}</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-muted">Socio</h6>
                    <p>
                        <a href="{{ route('socios.show', $reserva->socio) }}"><strong>{{ $reserva->socio->nombre_completo }}</strong></a><br>
                        DNI: {{ $reserva->socio->dni }}<br>
                        Tel: {{ $reserva->socio->telefono }}<br>
                        Email: {{ $reserva->socio->correo }}
                    </p>
                </div>
                <div class="col-md-6">
                    <h6 class="text-muted">Libro</h6>
                    <p>
                        <strong>{{ $reserva->ejemplar->libro->titulo }}</strong><br>
                        Autor: {{ $reserva->ejemplar->libro->autor }}<br>
                        ISBN: {{ $reserva->ejemplar->libro->isbn }}<br>
                        Ejemplar: <code>{{ $reserva->ejemplar->codigo_ejemplar }}</code>
                    </p>
                </div>
            </div>
            <dl class="row mb-0">
                <dt class="col-sm-3">Fecha de inicio (retiro)</dt>
                <dd class="col-sm-9">{{ $reserva->fecha_inicio->format('d/m/Y') }}</dd>
                <dt class="col-sm-3">Fecha de fin</dt>
                <dd class="col-sm-9">{{ $reserva->fecha_fin->format('d/m/Y') }}</dd>
                <dt class="col-sm-3">Registrada</dt>
                <dd class="col-sm-9">{{ $reserva->fecha_creacion?->format('d/m/Y H:i') }}</dd>
                @if ($reserva->fecha_retiro)
                    <dt class="col-sm-3">Retirada</dt>
                    <dd class="col-sm-9">
                        {{ $reserva->fecha_retiro->format('d/m/Y H:i') }}
                        @if ($reserva->prestamo)
                            — <a href="{{ route('prestamos.show', $reserva->prestamo) }}">ver préstamo #{{ $reserva->prestamo->id_prestamo }}</a>
                        @endif
                    </dd>
                @endif
                @if ($reserva->fecha_cancelacion)
                    <dt class="col-sm-3">Cancelada</dt>
                    <dd class="col-sm-9">{{ $reserva->fecha_cancelacion->format('d/m/Y H:i') }}</dd>
                    <dt class="col-sm-3">Motivo</dt>
                    <dd class="col-sm-9 mb-0">{{ $reserva->motivo_cancelacion }}</dd>
                @endif
            </dl>
        </div>
    </div>

    @if ($reserva->estaPendiente())
        @include('partials.modal-motivo', [
            'id' => 'modalCancelar',
            'titulo' => 'Cancelar Reserva',
            'pregunta' => '¿Está seguro que desea cancelar la reserva de',
            'nombre' => $reserva->socio->nombre_completo,
            'boton' => 'Confirmar Cancelación',
            'action' => route('reservas.cancelar', $reserva),
        ])
    @endif
@endsection
