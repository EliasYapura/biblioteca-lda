@extends('layouts.app')

@section('title', 'Nueva Reserva')

@section('actions')
    <a href="{{ route('portal.reservas.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver a mis reservas
    </a>
@endsection

@section('content')
    @if ($socio->sancionado)
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i> No puede hacer reservas porque se encuentra sancionado.
        </div>
    @else
        <div class="row">
            <div class="col-lg-8">
                <div class="alert alert-info">
                    <strong>Condiciones:</strong>
                    <ul class="mb-0">
                        <li>Solo puede reservar un ejemplar por libro.</li>
                        <li>No puede superar 3 libros entre préstamos activos y reservas a retirar.</li>
                        <li>La reserva dura 7 días hábiles desde la fecha de retiro.</li>
                        <li>Debe retirar el libro en la fecha de inicio seleccionada.</li>
                    </ul>
                </div>

                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="{{ route('portal.reservas.store') }}" id="formReserva">
                            @csrf

                            <div class="mb-3">
                                <label for="id_libro" class="form-label">Libro *</label>
                                <select id="id_libro" class="form-select" required
                                    data-url="{{ route('portal.reservas.ejemplares', '__LIBRO__') }}">
                                    <option value="">Seleccione un libro...</option>
                                    @foreach ($libros as $libro)
                                        <option value="{{ $libro->id_libro }}">{{ $libro->titulo }} — {{ $libro->autor }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="id_ejemplar" class="form-label">Ejemplar *</label>
                                <select id="id_ejemplar" name="id_ejemplar" required disabled
                                    class="form-select @error('id_ejemplar') is-invalid @enderror">
                                    <option value="">Primero seleccione un libro</option>
                                </select>
                                @error('id_ejemplar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="fecha_inicio" class="form-label">Fecha de retiro *</label>
                                    <input type="date" id="fecha_inicio" name="fecha_inicio" required
                                        min="{{ today()->addDay()->toDateString() }}" value="{{ old('fecha_inicio') }}"
                                        class="form-control @error('fecha_inicio') is-invalid @enderror">
                                    @error('fecha_inicio')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @else
                                        <small class="text-muted">Mínimo: mañana</small>
                                    @enderror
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
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            const libro = document.getElementById('id_libro');
            const ejemplar = document.getElementById('id_ejemplar');
            const inicio = document.getElementById('fecha_inicio');
            const fin = document.getElementById('fecha_fin');
            if (!libro) return;

            libro.addEventListener('change', async function () {
                ejemplar.replaceChildren(new Option(libro.value ? 'Cargando...' : 'Primero seleccione un libro', ''));
                ejemplar.disabled = true;
                if (!libro.value) return;

                const respuesta = await fetch(libro.dataset.url.replace('__LIBRO__', libro.value), { headers: { Accept: 'application/json' } });
                const ejemplares = respuesta.ok ? await respuesta.json() : [];

                ejemplar.replaceChildren(new Option(ejemplares.length ? 'Seleccione un ejemplar...' : 'No hay ejemplares disponibles', ''));
                ejemplares.forEach((e) => ejemplar.add(new Option(e.codigo_ejemplar, e.id_ejemplar)));
                ejemplar.disabled = ejemplares.length === 0;
            });

            // Vista previa de la fecha de fin: 7 días hábiles (el servidor la recalcula).
            inicio.addEventListener('change', function () {
                if (!inicio.value) { fin.value = ''; return; }
                const fecha = new Date(inicio.value + 'T00:00:00');
                let habiles = 0;
                while (habiles < 7) {
                    fecha.setDate(fecha.getDate() + 1);
                    if (fecha.getDay() !== 0 && fecha.getDay() !== 6) habiles++;
                }
                fin.value = fecha.toISOString().slice(0, 10);
            });
        })();
    </script>
@endpush
