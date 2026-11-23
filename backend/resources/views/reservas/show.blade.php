@extends('layouts.app')

@section('title', 'Detalle de la Reserva')
@section('permiso', 'reservas.gestionar')

@push('scripts')
    @vite('resources/js/paginas/reservas/ficha.js')
@endpush

@section('actions')
    <button type="button" class="btn btn-success d-none" data-pendiente
        data-bs-toggle="modal" data-bs-target="#modalRetirar" data-ruta="/reservas/{{ $idReserva }}/ejecucion">
        <i class="bi bi-box-arrow-right"></i> Retirar libro
    </button>
    <button type="button" class="btn btn-danger d-none" data-pendiente id="accion-cancelar"
        data-bs-toggle="modal" data-bs-target="#modalCancelar" data-ruta="/reservas/{{ $idReserva }}/cancelacion"
        data-exito="Reserva cancelada correctamente." data-destino="{{ route('reservas.index') }}">
        <i class="bi bi-x-circle"></i> Cancelar reserva
    </button>
    <a href="{{ route('reservas.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

{{--
    Sin datos: resources/js/paginas/reservas/ficha.js los pide a GET /api/v1/reservas/{id} y
    a la ficha del socio.
--}}
@section('content')
    <div id="ficha" data-id-reserva="{{ $idReserva }}">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="d-none" data-estado="datos">
            <div class="alert" id="estado-reserva">
                <strong>Estado:</strong>
                <span class="badge" data-estado-reserva></span>
                <span class="d-none" data-si="vencida">— La fecha de retiro ya pasó y el libro no fue retirado.</span>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-calendar-check me-2"></i>Reserva #<span data-campo="id_reserva"></span></h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Socio</h6>
                            <p>
                                <a data-href="{{ url('socios') }}/{id_socio}"><strong data-campo="socio_nombre"></strong></a><br>
                                DNI: <span data-campo="socio_dni"></span><br>
                                Tel: <span data-campo="socio_telefono"></span><br>
                                Email: <span data-campo="socio_correo"></span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Libro</h6>
                            <p>
                                <strong data-campo="libro.titulo"></strong><br>
                                Autor: <span data-campo="libro.autor"></span><br>
                                ISBN: <span data-campo="libro.isbn"></span><br>
                                Ejemplar: <code data-campo="ejemplar.codigo_ejemplar"></code>
                            </p>
                        </div>
                    </div>
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Fecha de inicio (retiro)</dt>
                        <dd class="col-sm-9" data-campo="inicio"></dd>
                        <dt class="col-sm-3">Fecha de fin</dt>
                        <dd class="col-sm-9" data-campo="fin"></dd>
                        <dt class="col-sm-3">Registrada</dt>
                        <dd class="col-sm-9" data-campo="creacion"></dd>
                        <dt class="col-sm-3 d-none" data-si="fecha_retiro">Retirada</dt>
                        <dd class="col-sm-9 d-none" data-si="fecha_retiro">
                            <span data-campo="retiro"></span>
                            <span class="d-none" data-si="id_prestamo">— <a data-href="{{ url('prestamos') }}/{id_prestamo}">ver préstamo #<span data-campo="id_prestamo"></span></a></span>
                        </dd>
                        <dt class="col-sm-3 d-none" data-si="fecha_cancelacion">Cancelada</dt>
                        <dd class="col-sm-9 d-none" data-si="fecha_cancelacion" data-campo="cancelacion"></dd>
                        <dt class="col-sm-3 d-none" data-si="fecha_cancelacion">Motivo</dt>
                        <dd class="col-sm-9 mb-0 d-none" data-si="fecha_cancelacion" data-campo="motivo_cancelacion"></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    @include('reservas._modales')
@endsection
