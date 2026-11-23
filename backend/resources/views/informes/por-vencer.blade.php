@extends('layouts.app')

@section('title', 'Préstamos por Vencer')
@section('permiso', 'prestamos.gestionar')

@push('scripts')
    @vite('resources/js/paginas/informes/por-vencer.js')
@endpush

@section('actions')
    @include('informes._acciones')
@endsection

{{-- GET /api/v1/prestamos?estado=activos&vence={fecha} (resources/js/paginas/informes/por-vencer.js). --}}
@section('content')
    <div class="card mb-3 no-print">
        <div class="card-body">
            <form method="GET" action="{{ route('informes.por-vencer') }}" class="row g-2 align-items-end" id="form-fecha">
                <div class="col-md-4">
                    <label for="fecha" class="form-label">Fecha de vencimiento</label>
                    <input type="date" id="fecha" name="fecha" class="form-control">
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

    <div id="informe">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="d-none" data-estado="datos">
            <p class="text-muted">
                Préstamos que vencen el <strong data-campo="dia"></strong> — <span data-campo="cantidad"></span> resultado(s).
            </p>

            <div class="card">
                <div class="card-body">
                    <div class="alert alert-info mb-0 d-none" data-vacio><i class="bi bi-info-circle"></i> No hay préstamos que venzan en esa fecha.</div>
                    <div data-con-datos>
                        @include('informes._tabla-prestamos')
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
