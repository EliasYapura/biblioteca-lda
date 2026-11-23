@extends('layouts.app')

@section('title', 'Reservas del Día')
@section('permiso', 'prestamos.gestionar')

@push('scripts')
    @vite('resources/js/paginas/informes/reservas-dia.js')
@endpush

@section('actions')
    @include('informes._acciones')
@endsection

{{-- GET /api/v1/reservas?estado=pendientes&retiro={hoy} (resources/js/paginas/informes/reservas-dia.js). --}}
@section('content')
    <div id="informe">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="d-none" data-estado="datos">
            <p class="text-muted">
                Reservas pendientes de retiro para hoy, <span data-campo="hoy"></span> — <span data-campo="cantidad"></span> resultado(s).
            </p>

            <div class="card">
                <div class="card-body">
                    <div class="alert alert-info mb-0 d-none" data-vacio><i class="bi bi-info-circle"></i> No hay reservas para retirar hoy.</div>
                    <div class="table-responsive" data-con-datos>
                        <table class="table table-sm table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Socio</th>
                                    <th>DNI</th>
                                    <th>Contacto</th>
                                    <th>Libro</th>
                                    <th>Ejemplar</th>
                                    <th>Fecha Fin</th>
                                    <th class="no-print">Acciones</th>
                                </tr>
                            </thead>
                            <tbody data-lista></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <template id="fila-reserva-dia">
        <tr>
            <td data-campo="socio_nombre"></td>
            <td data-campo="socio.dni"></td>
            <td>
                <small><i class="bi bi-telephone"></i> <span data-campo="socio.telefono"></span><br>
                    <i class="bi bi-envelope"></i> <span data-campo="socio.correo"></span></small>
            </td>
            <td data-campo="libro.titulo"></td>
            <td><code data-campo="ejemplar.codigo_ejemplar"></code></td>
            <td data-campo="fin"></td>
            <td class="no-print">
                <a data-href="{{ url('reservas') }}/{id_reserva}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-eye"></i> Ver
                </a>
            </td>
        </tr>
    </template>
@endsection
