{{--
    Confirmación sin motivo de una operación por la API, resuelta por
    resources/js/ui/confirmacion.js. El botón que abre el modal indica:
      data-ruta, data-metodo (POST, DELETE…), data-pregunta, data-exito, data-destino.
    Parámetros: $id, $titulo y, opcionales, $boton (texto del botón de confirmar) y $color.
--}}
@php($color ??= 'primary')

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-titulo" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $id }}-titulo">{{ $titulo }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form data-confirmacion-api data-metodo="POST">
                <div class="modal-body">
                    <p class="mb-0" data-pregunta></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-{{ $color }}" data-boton-confirmar>{{ $boton ?? 'Confirmar' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
