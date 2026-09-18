@extends('layouts.app')

@section('title', 'Gestión de Préstamos')

@section('actions')
    <a href="{{ route('prestamos.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Nuevo Préstamo
    </a>
@endsection

@section('content')
    <ul class="nav nav-pills mb-3">
        @foreach ($filtros as $clave => $etiqueta)
            <li class="nav-item">
                <a class="nav-link @if ($filtro === $clave) active @endif" href="{{ route('prestamos.index', ['filtro' => $clave]) }}">
                    {{ $etiqueta }}
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Préstamos {{ mb_strtolower($filtros[$filtro]) }}</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Socio</th>
                            <th>DNI</th>
                            <th>Libro</th>
                            <th>Ejemplar</th>
                            <th>Tipo</th>
                            <th>Fecha Retiro</th>
                            <th>Vencimiento</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($prestamos as $prestamo)
                            @php($vencido = $prestamo->estaVencido())
                            <tr class="{{ $vencido ? 'table-danger' : '' }}">
                                <td>{{ $prestamo->socio->nombre_completo }}</td>
                                <td>{{ $prestamo->socio->dni }}</td>
                                <td>
                                    <strong>{{ $prestamo->ejemplar->libro->titulo }}</strong><br>
                                    <small class="text-muted">{{ $prestamo->ejemplar->libro->autor }}</small>
                                </td>
                                <td><code>{{ $prestamo->ejemplar->codigo_ejemplar }}</code></td>
                                <td>
                                    <span class="badge bg-{{ $prestamo->tipo === 'sala' ? 'secondary' : 'primary' }}">
                                        {{ $prestamo->tipo === 'sala' ? 'Sala' : 'Normal' }}
                                    </span>
                                </td>
                                <td>{{ $prestamo->fecha_retiro->format('d/m/Y H:i') }}</td>
                                <td>
                                    {{ $prestamo->fecha_vencimiento->format('d/m/Y H:i') }}
                                    @if ($prestamo->estaActivo())
                                        <br>
                                        @if ($vencido)
                                            <small class="text-danger fw-bold">{{ $prestamo->diasRetraso() }} día(s) de retraso</small>
                                        @else
                                            <small class="text-muted">{{ (int) now()->diffInDays($prestamo->fecha_vencimiento) }} día(s) restantes</small>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    @if ($vencido)
                                        <span class="badge bg-danger">VENCIDO</span>
                                    @elseif ($prestamo->estaActivo())
                                        <span class="badge bg-warning text-dark">Activo</span>
                                    @else
                                        <span class="badge bg-success">Devuelto</span>
                                    @endif
                                    @if ($prestamo->renovado)
                                        <br><small class="text-info">Renovado</small>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        @if ($prestamo->estaActivo())
                                            <a href="{{ route('prestamos.devolucion', $prestamo) }}" class="btn btn-success" title="Devolver">
                                                <i class="bi bi-box-arrow-in-down"></i>
                                            </a>
                                            @if ($prestamo->puedeRenovarse())
                                                <button type="button" class="btn btn-info" title="Renovar"
                                                    data-bs-toggle="modal" data-bs-target="#modalRenovar"
                                                    data-renovar-action="{{ route('prestamos.renovar', $prestamo) }}">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>
                                            @endif
                                        @endif
                                        <a href="{{ route('prestamos.show', $prestamo) }}" class="btn btn-secondary" title="Ver detalles">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">No hay préstamos que mostrar para este filtro</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $prestamos->links() }}
        </div>
    </div>

    <div class="modal fade" id="modalRenovar" tabindex="-1" aria-labelledby="modalRenovarTitulo" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="modalRenovarTitulo">Renovar Préstamo</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form method="POST" action="#" id="formRenovar">
                    @csrf
                    <div class="modal-body">
                        <p>¿Confirma la renovación del préstamo?</p>
                        <ul class="mb-0">
                            <li>El nuevo vencimiento será a <strong>7 días hábiles desde hoy</strong>, a las 18:00.</li>
                            <li>Un préstamo solo puede renovarse <strong>una vez</strong>.</li>
                        </ul>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-info">Confirmar Renovación</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('modalRenovar').addEventListener('show.bs.modal', function (event) {
            document.getElementById('formRenovar').action = event.relatedTarget.dataset.renovarAction;
        });
    </script>
@endpush
