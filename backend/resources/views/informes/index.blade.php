@extends('layouts.app')

@section('title', 'Informes')
@section('permiso', 'prestamos.gestionar')

@push('scripts')
    @vite('resources/js/paginas/informes/indice.js')
@endpush

{{-- Los números los pide resources/js/paginas/informes/indice.js a la API. --}}
@section('content')
    <div class="row g-3 mb-4" id="indicadores">
        @foreach ([
            ['vencidos', 'Préstamos Vencidos', 'danger', 'exclamation-triangle'],
            ['vencen_hoy', 'Vencen Hoy', 'warning', 'clock'],
            ['reservas_hoy', 'Reservas Hoy', 'info', 'calendar-check'],
            ['activos', 'Préstamos Activos', 'primary', 'book'],
            ['total', 'Préstamos Históricos', 'secondary', 'archive'],
        ] as [$campo, $etiqueta, $color, $icono])
            <div class="col-6 col-lg">
                <div class="card border-{{ $color }} h-100 text-center">
                    <div class="card-body">
                        <i class="bi bi-{{ $icono }} fs-3 text-{{ $color }}"></i>
                        <h3 class="mb-0" data-campo="{{ $campo }}">…</h3>
                        <p class="text-muted mb-0">{{ $etiqueta }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        @foreach ([
            ['informes.vencidos', 'Libros No Devueltos', 'Préstamos activos cuya fecha de vencimiento ya pasó, con datos de contacto del socio.', 'danger', 'exclamation-octagon'],
            ['informes.por-vencer', 'Préstamos por Vencer', 'Préstamos que vencen en una fecha determinada (por defecto, hoy).', 'warning', 'hourglass-split'],
            ['informes.reservas-dia', 'Reservas del Día', 'Reservas pendientes cuyo retiro está previsto para hoy.', 'info', 'calendar-event'],
            ['informes.historial', 'Historial Completo', 'Historial de préstamos con filtros por fecha, socio, libro y estado.', 'secondary', 'clock-history'],
        ] as [$ruta, $titulo, $descripcion, $color, $icono])
            <div class="col-md-6">
                <a href="{{ route($ruta) }}" class="card border-{{ $color }} h-100 text-decoration-none text-reset">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-{{ $icono }} fs-2 text-{{ $color }} me-3"></i>
                            <h5 class="card-title mb-0">{{ $titulo }}</h5>
                        </div>
                        <p class="card-text text-muted mb-0">{{ $descripcion }}</p>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection
