@extends('layouts.app')

@section('title', 'Reservas del Día')

@section('actions')
    @include('informes._acciones')
@endsection

@section('content')
    <p class="text-muted">
        Reservas pendientes de retiro para hoy, {{ \App\Support\DiasHabiles::formatear(now()) }} — {{ $reservas->count() }} resultado(s).
    </p>

    <div class="card">
        <div class="card-body">
            @if ($reservas->isEmpty())
                <div class="alert alert-info mb-0"><i class="bi bi-info-circle"></i> No hay reservas para retirar hoy.</div>
            @else
                <div class="table-responsive">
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
                        <tbody>
                            @foreach ($reservas as $reserva)
                                <tr>
                                    <td>{{ $reserva->socio->nombre_completo }}</td>
                                    <td>{{ $reserva->socio->dni }}</td>
                                    <td>
                                        <small><i class="bi bi-telephone"></i> {{ $reserva->socio->telefono }}<br>
                                            <i class="bi bi-envelope"></i> {{ $reserva->socio->correo }}</small>
                                    </td>
                                    <td>{{ $reserva->ejemplar->libro->titulo }}</td>
                                    <td><code>{{ $reserva->ejemplar->codigo_ejemplar }}</code></td>
                                    <td>{{ $reserva->fecha_fin->format('d/m/Y') }}</td>
                                    <td class="no-print">
                                        <a href="{{ route('reservas.show', $reserva) }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-eye"></i> Ver
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
