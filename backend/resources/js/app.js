import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Modales de confirmación con motivo (bajas, cancelaciones, levantar sanción):
// el botón que abre el modal indica la URL del formulario y el nombre del registro.
document.addEventListener('show.bs.modal', (event) => {
    const boton = event.relatedTarget;
    if (!boton || !boton.dataset.action) {
        return;
    }

    const modal = event.target;
    const form = modal.querySelector('form');
    form.action = boton.dataset.action;
    form.reset();

    const nombre = modal.querySelector('[data-nombre]');
    if (nombre) {
        nombre.textContent = boton.dataset.nombre ?? '';
    }
});
