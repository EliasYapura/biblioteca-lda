@extends('layouts.app')

@section('title', 'Detalle del Préstamo')

@section('actions')
    @if ($prestamo->estaActivo())
        <a href="{{ route('prestamos.devolucion', $prestamo) }}" class="btn btn-success">
            <i class="bi bi-box-arrow-in-down"></i> Devolver
        </a>
        @if ($prestamo->puedeRenovarse())
            <form method="POST" action="{{ route('prestamos.renovar', $prestamo) }}"
                onsubmit="return confirm('¿Renovar el préstamo? El nuevo vencimiento será a 7 días hábiles desde hoy. Solo se permite una renovación.');">
                @csrf
                <button type="submit" class="btn btn-info"><i class="bi bi-arrow-repeat"></i> Renovar</button>
            </form>
        @endif
    @endif
    <a href="{{ route('prestamos.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    @if ($prestamo->estaVencido())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <strong>Préstamo vencido</strong> hace {{ $prestamo->diasRetraso() }} día(s).
        </div>
    @elseif ($prestamo->estaActivo())
        <div class="alert alert-warning">
            <i class="bi bi-clock"></i> Préstamo <strong>activo</strong>.
            @if ($motivo = $prestamo->motivoNoRenovable())
                <span class="text-muted">({{ $motivo }})</span>
            @endif
        </div>
    @else
        <div class="alert alert-success">
            <i class="bi bi-check-circle"></i> Préstamo <strong>devuelto</strong>
            el {{ $prestamo->fecha_devolucion?->format('d/m/Y H:i') }}.
            @if ($prestamo->diasRetraso() > 0)
                <span class="text-danger">Se devolvió con {{ $prestamo->diasRetraso() }} día(s) de retraso.</span>
            @endif
        </div>
    @endif

    @include('prestamos._info')

    @unless ($prestamo->estaActivo())
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-box-arrow-in-down me-2"></i>Devolución</h5>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Fecha de devolución</dt>
                    <dd class="col-sm-9">{{ $prestamo->fecha_devolucion ? \App\Support\DiasHabiles::formatear($prestamo->fecha_devolucion) : '-' }}</dd>
                    <dt class="col-sm-3">Observación</dt>
                    <dd class="col-sm-9 mb-0">{{ $prestamo->observacion_devolucion ?: '-' }}</dd>
                </dl>
            </div>
        </div>
    @endunless
@endsection
