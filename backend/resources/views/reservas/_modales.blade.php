{{--
    Modales de las acciones sobre una reserva pendiente. El botón que los abre indica la
    reserva en data-ruta:
      - retiro: conectarRetiro() (resources/js/comun/reservas.js);
      - cancelación con motivo: conectarConfirmaciones() (resources/js/ui/confirmacion.js).
--}}
<div class="modal fade" id="modalRetirar" tabindex="-1" aria-labelledby="modalRetirarTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalRetirarTitulo">Retirar Libro</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form>
                <div class="modal-body">
                    <p class="mb-0">¿Registrar que el socio retira el libro? La reserva se convertirá en préstamo.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Confirmar Retiro</button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.modal-motivo', [
    'id' => 'modalCancelar',
    'titulo' => 'Cancelar Reserva',
    'pregunta' => '¿Cancelar la reserva',
    'boton' => 'Confirmar Cancelación',
    'metodo' => 'POST',
    'api' => true,
])
