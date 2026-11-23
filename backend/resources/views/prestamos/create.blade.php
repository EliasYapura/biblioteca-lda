@extends('layouts.app')

@section('title', 'Nuevo Préstamo')
@section('permiso', 'prestamos.gestionar')

@push('scripts')
    @vite('resources/js/paginas/prestamos/nuevo.js')
@endpush

@section('actions')
    <a href="{{ route('prestamos.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    {{-- Se envía a POST /api/v1/prestamos (resources/js/paginas/prestamos/nuevo.js). --}}
    <form id="form-prestamo" data-modo="prestamo" novalidate>
        @include('partials.seleccion-socio-libro', ['modo' => 'prestamo'])

        <div id="paso_final" class="d-none">
            <div class="card mb-3">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-gear me-2"></i>Paso 3: Tipo de Préstamo</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Tipo de Préstamo *</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="tipo" id="tipo_normal" value="normal" checked>
                            <label class="form-check-label" for="tipo_normal">
                                <strong>Préstamo Normal</strong> - El socio se lleva el libro (7 días hábiles)
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="tipo" id="tipo_sala" value="sala">
                            <label class="form-check-label" for="tipo_sala">
                                <strong>Consulta en Sala</strong> - El socio lee el libro en la biblioteca
                            </label>
                        </div>
                    </div>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i>
                        <strong>Información:</strong> El préstamo se registrará con la fecha y hora actual.
                        La fecha de vencimiento se calculará automáticamente (7 días hábiles = lunes a viernes, hasta las 18:00).
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 mb-4">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-save"></i> Registrar Préstamo
                </button>
                <a href="{{ route('prestamos.index') }}" class="btn btn-secondary btn-lg">
                    <i class="bi bi-x-circle"></i> Cancelar
                </a>
            </div>
        </div>
    </form>
@endsection
