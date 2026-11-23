/**
 * Modales de confirmación que se resuelven por la API:
 *   - con motivo (partials/modal-motivo con `api`): bajas, cancelaciones, levantar una
 *     sanción, rechazar una solicitud;
 *   - sin motivo (partials/modal-confirmar): dar de baja o reactivar un usuario.
 *
 * El botón que abre el modal indica:
 *   data-ruta      ruta de la API, p. ej. "/socios/5"
 *   data-metodo    método, si no es el del modal (data-metodo del formulario)
 *   data-nombre    lo que se muestra en la pregunta del modal con motivo
 *   data-pregunta  la pregunta completa del modal sin motivo
 *   data-boton     el texto del botón de confirmar, si cambia según la operación
 *   data-exito     el aviso que se muestra después
 *   data-destino   adónde ir después (si falta, se recarga la página)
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
            const pregunta = modal.querySelector('[data-pregunta]');
            if (pregunta && boton?.dataset.pregunta !== undefined) {
                pregunta.textContent = boton.dataset.pregunta;
            }
            const confirmar = modal.querySelector('[data-boton-confirmar]');
            if (confirmar && boton?.dataset.boton !== undefined) {
                confirmar.textContent = boton.dataset.boton;
            }
        });

        formulario.addEventListener('submit', (evento) => {
            evento.preventDefault();
            if (!boton?.dataset.ruta) {
                return;
            }

            // Sin campo de motivo, o con el motivo vacío cuando es opcional, no se envía cuerpo.
            const motivo = formulario.elements.namedItem('motivo')?.value.trim() ?? '';
            const cuerpo = motivo === '' ? undefined : { motivo };
            const metodo = boton.dataset.metodo ?? formulario.dataset.metodo;

            mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
                try {
                    await pedir(metodo, boton.dataset.ruta, { cuerpo });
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
