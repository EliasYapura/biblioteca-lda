{{-- Tabla de préstamos con contacto del socio. Requiere $prestamos; $conRetraso agrega la columna de días. --}}
<div class="table-responsive">
    <table class="table table-sm table-striped align-middle">
        <thead>
            <tr>
                <th>Socio</th>
                <th>DNI</th>
                <th>Contacto</th>
                <th>Libro</th>
                <th>Ejemplar</th>
                <th>Fecha Retiro</th>
                <th>Vencimiento</th>
                @if ($conRetraso ?? false)
                    <th class="text-center">Días Retraso</th>
                @else
                    <th>Estado</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($prestamos as $prestamo)
                <tr>
                    <td><a href="{{ route('socios.show', $prestamo->socio) }}">{{ $prestamo->socio->nombre_completo }}</a></td>
                    <td>{{ $prestamo->socio->dni }}</td>
                    <td>
                        <small><i class="bi bi-telephone"></i> {{ $prestamo->socio->telefono }}<br>
                            <i class="bi bi-envelope"></i> {{ $prestamo->socio->correo }}</small>
                    </td>
                    <td>{{ $prestamo->ejemplar->libro->titulo }}</td>
                    <td><code>{{ $prestamo->ejemplar->codigo_ejemplar }}</code></td>
                    <td>{{ $prestamo->fecha_retiro->format('d/m/Y H:i') }}</td>
                    <td>{{ $prestamo->fecha_vencimiento->format('d/m/Y H:i') }}</td>
                    @if ($conRetraso ?? false)
                        <td class="text-center"><span class="badge bg-danger">{{ $prestamo->diasRetraso() }}</span></td>
                    @else
                        <td>
                            <span class="badge {{ $prestamo->estaVencido() ? 'bg-danger' : 'bg-warning text-dark' }}">
                                {{ $prestamo->estaVencido() ? 'Vencido' : 'Activo' }}
                            </span>
                            @if ($prestamo->renovado)
                                <small class="text-info">Renovado</small>
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
