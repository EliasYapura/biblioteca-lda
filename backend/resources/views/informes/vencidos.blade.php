@extends('layouts.app')

@section('title', 'Libros No Devueltos')
@section('permiso', 'prestamos.gestionar')

@push('scripts')
    @vite('resources/js/paginas/informes/vencidos.js')
@endpush

@section('actions')
    @include('informes._acciones')
@endsection

{{-- GET /api/v1/prestamos?estado=vencidos, completo (resources/js/paginas/informes/vencidos.js). --}}
@section('content')
    <div id="informe">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="d-none" data-estado="datos">
            <p class="text-muted">Generado el <span data-campo="generado"></span> — <span data-campo="cantidad"></span> préstamo(s) vencido(s).</p>

            <div class="card">
                <div class="card-body">
                    <div class="alert alert-success mb-0 d-none" data-vacio><i class="bi bi-check-circle"></i> No hay préstamos vencidos.</div>
                    <div data-con-datos>
                        @include('informes._tabla-prestamos', ['conRetraso' => true])
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
