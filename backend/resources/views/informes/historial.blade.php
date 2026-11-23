@extends('layouts.app')

@section('title', 'Historial Completo de Préstamos')
@section('permiso', 'prestamos.gestionar')

@push('scripts')
    @vite('resources/js/paginas/informes/historial.js')
@endpush

@section('actions')
    @include('informes._acciones')
@endsection

{{--
    GET /api/v1/prestamos con los filtros de la dirección (resources/js/paginas/informes/historial.js).
    Los nombres de los campos son los de la API, para que sus errores aparezcan junto a cada uno.
--}}
@section('content')
    <div class="card mb-3 no-print">
        <div class="card-header">
            <h6 class="mb-0"><i class="bi bi-funnel"></i> Filtros</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('informes.historial') }}" class="row g-3" id="form-filtros" novalidate>
                <div class="col-md-3">
                    <label for="retiro_desde" class="form-label">Retiro desde</label>
                    <input type="date" id="retiro_desde" name="retiro_desde" class="form-control">
                </div>
                <div class="col-md-3">
                    <label for="retiro_hasta" class="form-label">Retiro hasta</label>
                    <input type="date" id="retiro_hasta" name="retiro_hasta" class="form-control">
                </div>
                <div class="col-md-3">
                    <label for="estado" class="form-label">Estado</label>
                    <select id="estado" name="estado" class="form-select">
                        <option value="todos">Todos</option>
                        <option value="activos">Activo</option>
                        <option value="devueltos">Devuelto</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="socio" class="form-label">Socio</label>
                    <input type="text" id="socio" name="socio" maxlength="100" class="form-control" placeholder="DNI, apellido o nombres">
                </div>
                <div class="col-md-6">
                    <label for="libro" class="form-label">Libro</label>
                    <input type="text" id="libro" name="libro" maxlength="100" class="form-control" placeholder="Título, autor o ISBN">
                </div>
                <div class="col-md-6 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Filtrar</button>
                    <a href="{{ route('informes.historial') }}" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <div id="informe">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="d-none" data-estado="datos">
            <p class="text-muted"><span data-campo="total"></span> préstamo(s) encontrados.</p>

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
                            <tbody data-lista></tbody>
                            <tbody class="d-none" data-vacio>
                                <tr><td colspan="9" class="text-center text-muted">No hay préstamos que coincidan con los filtros.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div data-paginacion></div>
                </div>
            </div>
        </div>
    </div>

    <template id="fila-historial">
        <tr>
            <td><a data-href="{{ url('prestamos') }}/{id_prestamo}">#<span data-campo="id_prestamo"></span></a></td>
            <td><span data-campo="socio_nombre"></span><br><small class="text-muted">DNI <span data-campo="socio.dni"></span></small></td>
            <td data-campo="libro.titulo"></td>
            <td><code data-campo="ejemplar.codigo_ejemplar"></code></td>
            <td data-campo="retiro"></td>
            <td data-campo="vencimiento"></td>
            <td data-campo="devolucion"></td>
            <td><span class="badge" data-estado-prestamo></span></td>
            <td class="text-center">
                <span class="badge bg-danger d-none" data-si="dias_retraso"><span data-campo="dias_retraso"></span> día(s)</span>
                <span class="text-muted d-none" data-no="dias_retraso">-</span>
            </td>
        </tr>
    </template>
@endsection
