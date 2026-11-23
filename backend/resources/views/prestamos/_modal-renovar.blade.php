{{--
    Confirmación de la renovación. La resuelve conectarRenovacion()
    (resources/js/comun/prestamos.js) con la ruta que indica el botón en data-ruta.
--}}
<div class="modal fade" id="modalRenovar" tabindex="-1" aria-labelledby="modalRenovarTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="modalRenovarTitulo">Renovar Préstamo</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form>
                <div class="modal-body">
                    <p>¿Confirmar la renovación del préstamo?</p>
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
