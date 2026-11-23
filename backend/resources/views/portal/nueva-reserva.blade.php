@extends('layouts.app')

@section('title', 'Nueva Reserva')
@section('permiso', 'cuenta.propia')

@push('scripts')
    @vite('resources/js/paginas/portal/nueva-reserva.js')
@endpush

@section('actions')
    <a href="{{ route('portal.reservas.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver a mis reservas
    </a>
@endsection

{{--
    Sin datos: resources/js/paginas/portal/nueva-reserva.js pide los libros con ejemplares
    disponibles al catálogo, los ejemplares a la circulación del libro, y registra la
    reserva con POST /api/v1/reservas. Si la cuenta no puede operar, sólo se ve el aviso.
--}}
@section('content')
    @include('portal.partials.estado-cuenta')

    <div class="row d-none" id="formulario-reserva">
        <div class="col-lg-8">
            <div class="alert alert-info">
                <strong>Condiciones:</strong>
                <ul class="mb-0">
                    <li>Solo se puede reservar un ejemplar por libro.</li>
                    <li>No se pueden superar 3 libros entre préstamos activos y reservas a retirar.</li>
                    <li>La reserva dura 7 días hábiles desde la fecha de retiro.</li>
                    <li>El libro se retira en la fecha de inicio seleccionada.</li>
                </ul>
            </div>

            <div class="card">
                <div class="card-body">
                    <form id="form-reserva" novalidate>
                        <div class="mb-3">
                            <label for="id_libro" class="form-label">Libro *</label>
                            <select id="id_libro" class="form-select" required>
                                <option value="">Seleccionar un libro...</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="id_ejemplar" class="form-label">Ejemplar *</label>
                            <select id="id_ejemplar" name="id_ejemplar" required disabled class="form-select">
                                <option value="">Primero, seleccionar un libro</option>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_inicio" class="form-label">Fecha de retiro *</label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" required class="form-control">
                                <small class="text-muted">Mínimo: mañana</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fecha_fin" class="form-label">Fecha de fin</label>
                                <input type="date" id="fecha_fin" class="form-control" readonly>
                                <small class="text-muted">Se calcula automáticamente (7 días hábiles)</small>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary"><i class="bi bi-calendar-check"></i> Confirmar Reserva</button>
                        <a href="{{ route('portal.reservas.index') }}" class="btn btn-secondary">Cancelar</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
