@extends('layouts.app')

@section('title', 'Historial Completo de Préstamos')

@section('actions')
    @include('informes._acciones')
@endsection

@section('content')
    <div class="card mb-3 no-print">
        <div class="card-header">
            <h6 class="mb-0"><i class="bi bi-funnel"></i> Filtros</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('informes.historial') }}" class="row g-3">
                <div class="col-md-3">
                    <label for="fecha_desde" class="form-label">Retiro desde</label>
                    <input type="date" id="fecha_desde" name="fecha_desde" value="{{ $filtros['fecha_desde'] ?? '' }}"
                        class="form-control @error('fecha_desde') is-invalid @enderror">
                    @error('fecha_desde') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label for="fecha_hasta" class="form-label">Retiro hasta</label>
                    <input type="date" id="fecha_hasta" name="fecha_hasta" value="{{ $filtros['fecha_hasta'] ?? '' }}"
                        class="form-control @error('fecha_hasta') is-invalid @enderror">
                    @error('fecha_hasta') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label for="estado" class="form-label">Estado</label>
                    <select id="estado" name="estado" class="form-select">
                        <option value="">Todos</option>
                        <option value="activo" @selected(($filtros['estado'] ?? '') === 'activo')>Activo</option>
                        <option value="devuelto" @selected(($filtros['estado'] ?? '') === 'devuelto')>Devuelto</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="socio" class="form-label">Socio</label>
                    <input type="text" id="socio" name="socio" value="{{ $filtros['socio'] ?? '' }}" class="form-control"
                        placeholder="DNI, apellido o nombres">
                </div>
                <div class="col-md-6">
                    <label for="libro" class="form-label">Libro</label>
                    <input type="text" id="libro" name="libro" value="{{ $filtros['libro'] ?? '' }}" class="form-control"
                        placeholder="Título, autor o ISBN">
                </div>
                <div class="col-md-6 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Filtrar</button>
                    <a href="{{ route('informes.historial') }}" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <p class="text-muted">{{ $prestamos->total() }} préstamo(s) encontrados.</p>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-striped align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Socio</th>
                            <th>Libro</th>
                            <th>Ejemplar</th>
                            <th>Fecha Retiro</th>
                            <th>Vencimiento</th>
                            <th>Devolución</th>
                            <th>Estado</th>
                            <th class="text-center">Retraso</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($prestamos as $prestamo)
                            @php($retraso = $prestamo->diasRetraso())
                            <tr>
                                <td><a href="{{ route('prestamos.show', $prestamo) }}">#{{ $prestamo->id_prestamo }}</a></td>
                                <td>{{ $prestamo->socio->nombre_completo }}<br><small class="text-muted">DNI {{ $prestamo->socio->dni }}</small></td>
                                <td>{{ $prestamo->ejemplar->libro->titulo }}</td>
                                <td><code>{{ $prestamo->ejemplar->codigo_ejemplar }}</code></td>
                                <td>{{ $prestamo->fecha_retiro->format('d/m/Y H:i') }}</td>
                                <td>{{ $prestamo->fecha_vencimiento->format('d/m/Y H:i') }}</td>
                                <td>{{ $prestamo->fecha_devolucion?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td>
                                    @if ($prestamo->estaVencido())
                                        <span class="badge bg-danger">Vencido</span>
                                    @elseif ($prestamo->estaActivo())
                                        <span class="badge bg-warning text-dark">Activo</span>
                                    @else
                                        <span class="badge bg-success">Devuelto</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($retraso > 0)
                                        <span class="badge bg-danger">{{ $retraso }} día(s)</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">No hay préstamos que coincidan con los filtros.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $prestamos->links() }}
        </div>
    </div>
@endsection
