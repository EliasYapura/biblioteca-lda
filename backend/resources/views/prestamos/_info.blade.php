{{-- Datos del préstamo: compartido por el detalle y la pantalla de devolución. --}}
@php($fmt = fn ($fecha) => $fecha ? \App\Support\DiasHabiles::formatear($fecha) : '-')

<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Información del Préstamo #{{ $prestamo->id_prestamo }}</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-muted">Socio</h6>
                <p class="mb-3">
                    <a href="{{ route('socios.show', $prestamo->socio) }}"><strong>{{ $prestamo->socio->nombre_completo }}</strong></a>
                    @if ($prestamo->socio->sancionado)
                        <span class="badge bg-danger">Sancionado</span>
                    @endif
                    <br>
                    DNI: {{ $prestamo->socio->dni }}<br>
                    Tel: {{ $prestamo->socio->telefono }}<br>
                    Email: {{ $prestamo->socio->correo }}
                </p>
            </div>
            <div class="col-md-6">
                <h6 class="text-muted">Libro</h6>
                <p class="mb-3">
                    <a href="{{ route('libros.show', $prestamo->ejemplar->libro) }}"><strong>{{ $prestamo->ejemplar->libro->titulo }}</strong></a><br>
                    Autor: {{ $prestamo->ejemplar->libro->autor }}<br>
                    ISBN: {{ $prestamo->ejemplar->libro->isbn }}<br>
                    Ejemplar: <code>{{ $prestamo->ejemplar->codigo_ejemplar }}</code>
                </p>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <h6 class="text-muted">Fecha de Retiro</h6>
                <p>{{ $fmt($prestamo->fecha_retiro) }}</p>
            </div>
            <div class="col-md-4">
                <h6 class="text-muted">Fecha de Vencimiento</h6>
                <p class="{{ $prestamo->estaVencido() ? 'text-danger fw-bold' : '' }}">{{ $fmt($prestamo->fecha_vencimiento) }}</p>
            </div>
            <div class="col-md-4">
                <h6 class="text-muted">Tipo de Préstamo</h6>
                <p>
                    <span class="badge bg-{{ $prestamo->tipo === 'sala' ? 'secondary' : 'primary' }}">
                        {{ $prestamo->tipo === 'sala' ? 'Consulta en Sala' : 'Préstamo Normal' }}
                    </span>
                    @if ($prestamo->renovado)
                        <br><small class="text-info"><i class="bi bi-arrow-repeat"></i> Renovado</small>
                    @endif
                    @if ($prestamo->id_reserva)
                        <br><small class="text-muted"><i class="bi bi-calendar-check"></i> Originado en la reserva #{{ $prestamo->id_reserva }}</small>
                    @endif
                </p>
            </div>
        </div>
    </div>
</div>
