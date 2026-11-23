{{-- Pasos 1 y 2 compartidos por los formularios de préstamo y reserva (ver resources/js/comun/seleccion.js). --}}
<input type="hidden" name="id_socio" id="id_socio">
<input type="hidden" name="id_ejemplar" id="id_ejemplar">

<div class="card mb-3">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-person me-2"></i>Paso 1: Seleccionar Socio</h5>
    </div>
    <div class="card-body">
        <div id="busqueda_socio">
            <label for="buscar_socio" class="form-label">Buscar Socio *</label>
            <input type="text" class="form-control" id="buscar_socio" autocomplete="off"
                placeholder="Buscar por DNI, apellido o nombres...">
            <small class="text-muted">Escribir al menos 3 caracteres para buscar</small>
            <div id="resultados_socio" class="list-group mt-2 d-none" style="max-height: 300px; overflow-y: auto;"></div>
        </div>

        <div id="socio_seleccionado" class="d-none">
            <div class="border border-success rounded p-3 bg-light d-flex justify-content-between align-items-start">
                <div>
                    <h6 class="mb-1">
                        <i class="bi bi-person-check-fill text-success"></i> <strong id="socio_nombre"></strong>
                        <span id="socio_sancionado" class="badge bg-danger d-none">SANCIONADO</span>
                    </h6>
                    <p class="mb-0">
                        <strong>DNI:</strong> <span id="socio_dni"></span><br>
                        <strong>Préstamos activos:</strong> <span id="socio_prestamos" class="badge bg-info"></span>
                    </p>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger" id="cambiar_socio">
                    <i class="bi bi-x"></i> Cambiar
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3 d-none" id="paso_libro">
    <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-book me-2"></i>Paso 2: Seleccionar Ejemplar</h5>
    </div>
    <div class="card-body">
        <div id="busqueda_libro">
            <label for="buscar_libro" class="form-label">Buscar Libro *</label>
            <input type="text" class="form-control" id="buscar_libro" autocomplete="off"
                placeholder="Buscar por título, autor o ISBN...">
            <small class="text-muted">Escribir al menos 3 caracteres para buscar</small>
            <div id="resultados_libro" class="list-group mt-2 d-none" style="max-height: 300px; overflow-y: auto;"></div>
        </div>

        <div id="libro_seleccionado" class="d-none">
            <div class="border border-success rounded p-3 bg-light d-flex justify-content-between align-items-start">
                <div>
                    <h6 class="mb-1"><i class="bi bi-book-fill text-success"></i> <strong id="libro_titulo"></strong></h6>
                    <p class="mb-1">
                        <strong>Autor:</strong> <span id="libro_autor"></span><br>
                        <strong>ISBN:</strong> <span id="libro_isbn"></span>
                    </p>
                    <p class="mb-0"><strong>Ejemplar:</strong> <code id="ejemplar_codigo"></code></p>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger" id="cambiar_libro">
                    <i class="bi bi-x"></i> Cambiar
                </button>
            </div>

            @if (($modo ?? 'prestamo') === 'reserva')
                <div id="elegir_ejemplar" class="mt-3 d-none">
                    <label class="form-label">Ejemplares disponibles *</label>
                    <div id="lista_ejemplares"></div>
                </div>
            @endif
        </div>
    </div>
</div>
