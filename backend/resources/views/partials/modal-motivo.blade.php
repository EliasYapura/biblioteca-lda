{{--
    Modal de confirmación que exige un motivo (bajas lógicas, cancelaciones, levantar sanción).
    Parámetros: $id, $titulo, $pregunta, $boton, $metodo (POST/DELETE), $color (danger/warning/success)
    y opcionalmente $action (si no se indica, la toma del botón que abre el modal: data-action).
--}}
@php($color ??= 'danger')

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-titulo" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-{{ $color }} {{ $color === 'warning' ? 'text-dark' : 'text-white' }}">
                <h5 class="modal-title" id="{{ $id }}-titulo">{{ $titulo }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="POST" action="{{ $action ?? '#' }}">
                @csrf
                @if (($metodo ?? 'POST') !== 'POST')
                    @method($metodo)
                @endif
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        {{ $pregunta }} <strong data-nombre>{{ $nombre ?? '' }}</strong>
                    </div>
                    <div class="mb-3">
                        <label for="{{ $id }}-motivo" class="form-label">Motivo *</label>
                        <textarea class="form-control" id="{{ $id }}-motivo" name="motivo" rows="3" required
                            maxlength="1000" placeholder="Indique el motivo..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-{{ $color }}">{{ $boton }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
