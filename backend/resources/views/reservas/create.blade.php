@extends('layouts.app')

@section('title', 'Nueva Reserva')

@section('actions')
    <a href="{{ route('reservas.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('reservas.store') }}" data-modo="reserva"
        data-url-socios="{{ route('buscar.socios') }}"
        data-url-libros="{{ route('buscar.libros') }}"
        data-url-ejemplares="{{ route('buscar.ejemplares', '__LIBRO__') }}">
        @csrf

        @include('partials.seleccion-socio-libro', ['modo' => 'reserva'])

        <div id="paso_final" class="d-none">
            <div class="card mb-3">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-calendar-range me-2"></i>Paso 3: Fechas de la Reserva</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fecha_inicio" class="form-label">Fecha de Inicio (Retiro) *</label>
                            <input type="date" id="fecha_inicio" name="fecha_inicio" required min="{{ today()->toDateString() }}"
                                class="form-control @error('fecha_inicio') is-invalid @enderror" value="{{ old('fecha_inicio') }}">
                            @error('fecha_inicio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="fecha_fin" class="form-label">Fecha de Fin (Devolución) *</label>
                            <input type="date" id="fecha_fin" name="fecha_fin" required min="{{ today()->toDateString() }}"
                                class="form-control @error('fecha_fin') is-invalid @enderror" value="{{ old('fecha_fin') }}">
                            @error('fecha_fin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i>
                        Al retirar el libro, la reserva se convierte automáticamente en préstamo con vencimiento
                        en la fecha de fin a las 18:00. Solo se puede reservar un ejemplar por libro.
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 mb-4">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-save"></i> Registrar Reserva
                </button>
                <a href="{{ route('reservas.index') }}" class="btn btn-secondary btn-lg">
                    <i class="bi bi-x-circle"></i> Cancelar
                </a>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    @vite('resources/js/circulacion.js')
@endpush
