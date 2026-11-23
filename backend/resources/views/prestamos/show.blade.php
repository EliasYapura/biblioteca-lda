@extends('layouts.app')

@section('title', 'Detalle del Préstamo')
@section('permiso', 'prestamos.gestionar')

@push('scripts')
    @vite('resources/js/paginas/prestamos/ficha.js')
@endpush

@section('actions')
    <a href="{{ route('prestamos.devolucion', $idPrestamo) }}" class="btn btn-success d-none" id="accion-devolver">
        <i class="bi bi-box-arrow-in-down"></i> Devolver
    </a>
    <button type="button" class="btn btn-info d-none" id="accion-renovar"
        data-bs-toggle="modal" data-bs-target="#modalRenovar" data-ruta="/prestamos/{{ $idPrestamo }}/renovacion">
        <i class="bi bi-arrow-repeat"></i> Renovar
    </button>
    <a href="{{ route('prestamos.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

{{-- Sin datos: resources/js/paginas/prestamos/ficha.js los pide a GET /api/v1/prestamos/{id}. --}}
@section('content')
    <div id="ficha" data-id-prestamo="{{ $idPrestamo }}">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="d-none" data-estado="datos">
            <div class="alert" id="estado-prestamo">
                <i class="bi"></i> <span data-texto></span>
                <span class="text-muted" data-detalle></span>
            </div>

            @include('prestamos._info')

            <div class="card mb-4 d-none" id="devolucion">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-box-arrow-in-down me-2"></i>Devolución</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Fecha de devolución</dt>
                        <dd class="col-sm-9" data-campo="devuelto"></dd>
                        <dt class="col-sm-3">Observación</dt>
                        <dd class="col-sm-9 mb-0" data-campo="observacion_devolucion"></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    @include('prestamos._modal-renovar')
@endsection
