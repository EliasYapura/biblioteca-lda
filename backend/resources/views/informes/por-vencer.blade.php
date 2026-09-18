@extends('layouts.app')

@section('title', 'Préstamos por Vencer')

@section('actions')
    @include('informes._acciones')
@endsection

@section('content')
    <div class="card mb-3 no-print">
        <div class="card-body">
            <form method="GET" action="{{ route('informes.por-vencer') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="fecha" class="form-label">Fecha de vencimiento</label>
                    <input type="date" id="fecha" name="fecha" class="form-control" value="{{ $fecha->toDateString() }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Consultar</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('informes.por-vencer') }}" class="btn btn-outline-secondary w-100">Hoy</a>
                </div>
            </form>
        </div>
    </div>

    <p class="text-muted">
        Préstamos que vencen el <strong>{{ \App\Support\DiasHabiles::formatear($fecha->copy()->setTime(18, 0)) }}</strong>
        — {{ $prestamos->count() }} resultado(s).
    </p>

    <div class="card">
        <div class="card-body">
            @if ($prestamos->isEmpty())
                <div class="alert alert-info mb-0"><i class="bi bi-info-circle"></i> No hay préstamos que venzan en esa fecha.</div>
            @else
                @include('informes._tabla-prestamos')
            @endif
        </div>
    </div>
@endsection
