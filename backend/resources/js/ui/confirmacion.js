/**
 * Modales de confirmación con motivo que se resuelven por la API (partials/modal-motivo
 * con `api`): bajas, cancelaciones, levantar una sanción.
 *
 * El botón que abre el modal indica:
 *   data-ruta     ruta de la API, p. ej. "/socios/5"
 *   data-nombre   lo que se muestra en la pregunta
 *   data-exito    el aviso que se muestra después
 *   data-destino  adónde ir después (si falta, se recarga la página)
 *
 * El modal indica el método (data-metodo, p. ej. DELETE) y si el motivo es opcional.
 */

import { pedir } from '../api/cliente';
import { dejarAviso } from '../api/sesion';
import { limpiarErrores, marcarErrores, mientrasEspera, mostrarError } from './avisos';

export function conectarConfirmaciones() {
    document.querySelectorAll('form[data-confirmacion-api]').forEach((formulario) => {
        const modal = formulario.closest('.modal');
        let boton = null;

        modal.addEventListener('show.bs.modal', (evento) => {
            boton = evento.relatedTarget;
            formulario.reset();
            limpiarErrores(formulario);
            const nombre = modal.querySelector('[data-nombre]');
            if (nombre && boton?.dataset.nombre !== undefined) {
                nombre.textContent = boton.dataset.nombre;
            }
        });

        formulario.addEventListener('submit', (evento) => {
            evento.preventDefault();
            if (!boton?.dataset.ruta) {
                return;
            }

            const motivo = formulario.motivo.value.trim();
            const cuerpo = motivo === '' ? {} : { motivo };

            mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
                try {
                    await pedir(formulario.dataset.metodo, boton.dataset.ruta, { cuerpo });
                } catch (error) {
                    if (error.esValidacion && marcarErrores(formulario, error.errores)) {
                        return;
                    }
                    window.bootstrap.Modal.getInstance(modal)?.hide();
                    mostrarError(error);
                    return;
                }

                if (boton.dataset.exito) {
                    dejarAviso(boton.dataset.exito, 'success');
                }
                window.location.assign(boton.dataset.destino ?? window.location.href);
            });
        });
    });
}
