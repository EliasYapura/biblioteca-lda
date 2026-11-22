/**
 * Formularios que se envían a la API en vez de al servidor web.
 */

import { api } from '../api/cliente';

/**
 * Los campos del formulario como objeto, para enviarlos como JSON. Los archivos quedan
 * afuera: van por multipart, con FormData.
 *
 * @param {HTMLFormElement} formulario
 * @returns {Record<string, string>}
 */
export function datosDelFormulario(formulario) {
    const datos = {};
    new FormData(formulario).forEach((valor, campo) => {
        if (!(valor instanceof File)) {
            datos[campo] = valor;
        }
    });
    return datos;
}

/**
 * Completa los campos del formulario con los datos de un recurso (edición).
 *
 * @param {HTMLFormElement} formulario
 * @param {Record<string, unknown>} datos
 */
export function cargarEnFormulario(formulario, datos) {
    Object.entries(datos).forEach(([campo, valor]) => {
        const control = formulario.elements.namedItem(campo);
        if (control && !(control instanceof RadioNodeList) && control.type !== 'file') {
            if (control.type === 'checkbox') {
                control.checked = Boolean(valor);
            } else {
                control.value = valor ?? '';
            }
        }
    });
}

/**
 * Muestra en `img` una imagen protegida de la API. Una etiqueta <img> no puede enviar el
 * token, así que se pide con fetch y se muestra como blob. Si `enlace` se indica, abre la
 * imagen en tamaño completo.
 *
 * @param {HTMLImageElement} img
 * @param {string} ruta  Ruta dentro de /api/v1.
 * @param {HTMLAnchorElement} [enlace]
 */
export async function mostrarImagenProtegida(img, ruta, enlace) {
    const archivo = await api.archivo(ruta);
    const url = URL.createObjectURL(archivo);
    img.src = url;
    if (enlace) {
        enlace.href = url;
    }
}
