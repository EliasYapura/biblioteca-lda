{{--
    Modal de confirmación que exige un motivo (bajas lógicas, cancelaciones, levantar sanción).
    Parámetros: $id, $titulo, $pregunta, $boton, $metodo (POST/DELETE), $color (danger/warning/success)
    y opcionalmente $action (si no se indica, la toma del botón que abre el modal: data-action)
    y $motivoOpcional (true cuando el motivo no es obligatorio, como al cancelar el socio) y
    $cerrar (texto del botón que cierra sin confirmar; por defecto "Cancelar").

    Con $api = true el formulario no se envía al servidor web: lo resuelve la API
    (resources/js/ui/confirmacion.js), con la ruta que indica el botón en data-ruta.
--}}
@php($color ??= 'danger')
@php($motivoOpcional ??= false)
@php($api ??= false)

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-titulo" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-{{ $color }} {{ $color === 'warning' ? 'text-dark' : 'text-white' }}">
                <h5 class="modal-title" id="{{ $id }}-titulo">{{ $titulo }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            @if ($api)
                <form data-confirmacion-api data-metodo="{{ $metodo ?? 'POST' }}">
            @else
                <form method="POST" action="{{ $action ?? '#' }}">
                @csrf
                @if (($metodo ?? 'POST') !== 'POST')
                    @method($metodo)
                @endif
            @endif
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        {{ $pregunta }} <strong data-nombre>{{ $nombre ?? '' }}</strong>{{ str_starts_with($pregunta, '¿') ? '?' : '' }}
                    </div>
                    <div class="mb-3">
                        <label for="{{ $id }}-motivo" class="form-label">{{ $motivoOpcional ? 'Motivo (opcional)' : 'Motivo *' }}</label>
                        <textarea class="form-control" id="{{ $id }}-motivo" name="motivo" rows="3" @required(! $motivoOpcional)
                            maxlength="{{ $motivoOpcional ? 500 : 1000 }}" placeholder="Escribir el motivo..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ $cerrar ?? 'Cancelar' }}</button>
                    <button type="submit" class="btn btn-{{ $color }}">{{ $boton }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
