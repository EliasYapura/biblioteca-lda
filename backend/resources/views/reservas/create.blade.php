@extends('layouts.app')

@section('title', 'Nueva Reserva')
@section('permiso', 'reservas.gestionar')

@push('scripts')
    @vite('resources/js/paginas/reservas/nueva.js')
@endpush

@section('actions')
    <a href="{{ route('reservas.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    {{-- Se envía a POST /api/v1/reservas (resources/js/paginas/reservas/nueva.js). --}}
    <form id="form-reserva" data-modo="reserva" novalidate>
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
                            <input type="date" id="fecha_inicio" name="fecha_inicio" required class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="fecha_fin" class="form-label">Fecha de Fin (Devolución) *</label>
                            <input type="date" id="fecha_fin" name="fecha_fin" required class="form-control">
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
