{{--
    Datos del préstamo: compartido por el detalle y la pantalla de devolución. Los completa
    mostrarInfo() (resources/js/comun/prestamos.js) con el préstamo y la ficha del socio.
--}}
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Información del Préstamo #<span data-campo="id_prestamo"></span></h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-muted">Socio</h6>
                <p class="mb-3">
                    <a data-enlace-socio><strong data-campo="socio_nombre"></strong></a>
                    <span class="badge bg-danger d-none" data-si="socio_sancionado">Sancionado</span>
                    <br>
                    DNI: <span data-campo="socio_dni"></span><br>
                    Tel: <span data-campo="socio_telefono"></span><br>
                    Email: <span data-campo="socio_correo"></span>
                </p>
            </div>
            <div class="col-md-6">
                <h6 class="text-muted">Libro</h6>
                <p class="mb-3">
                    <a data-enlace-libro><strong data-campo="libro.titulo"></strong></a><br>
                    Autor: <span data-campo="libro.autor"></span><br>
                    ISBN: <span data-campo="libro.isbn"></span><br>
                    Ejemplar: <code data-campo="ejemplar.codigo_ejemplar"></code>
                </p>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <h6 class="text-muted">Fecha de Retiro</h6>
                <p data-campo="retiro"></p>
            </div>
            <div class="col-md-4">
                <h6 class="text-muted">Fecha de Vencimiento</h6>
                <p data-campo="vencimiento" data-vencimiento></p>
            </div>
            <div class="col-md-4">
                <h6 class="text-muted">Tipo de Préstamo</h6>
                <p>
                    <span class="badge" data-tipo data-campo="tipo_etiqueta"></span>
                    <span class="d-none" data-si="renovado"><br><small class="text-info"><i class="bi bi-arrow-repeat"></i> Renovado</small></span>
                    <span class="d-none" data-si="id_reserva"><br><small class="text-muted"><i class="bi bi-calendar-check"></i>
                        Originado en la reserva #<span data-campo="id_reserva"></span></small></span>
                </p>
            </div>
        </div>
    </div>
</div>
