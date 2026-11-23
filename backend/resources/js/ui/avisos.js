/**
 * Avisos y errores de formulario con el estilo de Bootstrap.
 *
 * Todo el texto se escribe con textContent, nunca con innerHTML: los mensajes pueden
 * traer datos que cargó un usuario.
 */

import { ErrorApi } from '../api/cliente';

/**
 * Muestra una alerta en el contenedor #avisos del layout.
 *
 * @param {string} texto
 * @param {'success'|'danger'|'warning'|'info'} tipo
 * @param {string[]} detalle  Lista opcional, p. ej. los motivos de una regla de negocio.
 */
export function mostrarAviso(texto, tipo = 'danger', detalle = []) {
    const contenedor = document.getElementById('avisos');
    if (!contenedor) {
        return;
    }

    const alerta = elemento('div', `alert alert-${tipo} alert-dismissible fade show`);
    alerta.setAttribute('role', 'alert');
    alerta.append(document.createTextNode(texto));

    if (detalle.length > 0) {
        const lista = elemento('ul', 'mb-0 mt-1');
        detalle.forEach((linea) => lista.append(elemento('li', '', linea)));
        alerta.append(lista);
    }

    const cerrar = elemento('button', 'btn-close');
    cerrar.type = 'button';
    cerrar.dataset.bsDismiss = 'alert';
    cerrar.setAttribute('aria-label', 'Cerrar');
    alerta.append(cerrar);

    contenedor.replaceChildren(alerta);
    alerta.scrollIntoView({ block: 'nearest' });
}

/**
 * Muestra un error de la API. Los de validación (422) van junto a cada campo del
 * formulario, si se indica; el resto, como alerta.
 *
 * @param {unknown} error
 * @param {HTMLFormElement} [formulario]
 */
export function mostrarError(error, formulario) {
    if (!(error instanceof ErrorApi)) {
        console.error(error);
        mostrarAviso('Ocurrió un error inesperado. Volver a intentar.');
        return;
    }

    // El 401 ya llevó a la página de ingreso.
    if (error.estado === 401 && error.codigo !== 'credenciales_invalidas') {
        return;
    }

    if (error.esValidacion) {
        if (formulario && marcarErrores(formulario, error.errores)) {
            return;
        }
        // Errores de campos que no están a la vista: se listan en el aviso.
        mostrarAviso('No se pudo completar la operación:', 'danger', Object.values(error.errores).flat());
        return;
    }

    const tipo = error.estado === 409 ? 'warning' : 'danger';

    // El mensaje de una regla de negocio es su primer motivo: con uno solo alcanza con el
    // mensaje, y con varios se listan todos, como el aviso que mostraba el mostrador.
    if (error.motivos.length > 1) {
        mostrarAviso('No se pudo completar la operación:', tipo, error.motivos);
    } else {
        mostrarAviso(error.message, tipo);
    }
}

/**
 * Marca los campos con error. Devuelve false si ninguno de los campos con error está en el
 * formulario, para que el llamador lo muestre como alerta.
 *
 * @param {HTMLFormElement} formulario
 * @param {Record<string, string[]>} errores
 */
export function marcarErrores(formulario, errores) {
    limpiarErrores(formulario);
    let marcados = 0;

    Object.entries(errores).forEach(([campo, mensajes]) => {
        const control = formulario.elements.namedItem(campo);
        // Un campo oculto (p. ej. el socio elegido en una búsqueda) no puede mostrar el error:
        // queda para la lista del aviso.
        if (!(control instanceof HTMLElement) || control.type === 'hidden') {
            return;
        }

        control.classList.add('is-invalid');
        let feedback = control.parentElement.querySelector(`.invalid-feedback[data-campo="${campo}"]`);
        if (!feedback) {
            feedback = elemento('div', 'invalid-feedback');
            feedback.dataset.campo = campo;
            control.insertAdjacentElement('afterend', feedback);
        }
        feedback.textContent = mensajes[0];
        marcados++;
    });

    formulario.querySelector('.is-invalid')?.focus();

    return marcados > 0;
}

export function limpiarErrores(formulario) {
    formulario.querySelectorAll('.is-invalid').forEach((control) => control.classList.remove('is-invalid'));
    formulario.querySelectorAll('.invalid-feedback[data-campo]').forEach((feedback) => feedback.remove());
}

/**
 * Deshabilita el botón mientras dura `tarea`, para que no se envíe dos veces.
 *
 * @template T
 * @param {HTMLButtonElement} boton
 * @param {() => Promise<T>} tarea
 * @returns {Promise<T>}
 */
export async function mientrasEspera(boton, tarea) {
    boton.disabled = true;
    try {
        return await tarea();
    } finally {
        boton.disabled = false;
    }
}

function elemento(tag, clases, texto) {
    const el = document.createElement(tag);
    if (clases) {
        el.className = clases;
    }
    if (texto !== undefined) {
        el.textContent = texto;
    }
    return el;
}
