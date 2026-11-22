/**
 * Alta y edición de libros (libros/create.blade.php y libros/edit.blade.php).
 *
 * - Alta: POST /api/v1/libros (multipart). Si el ISBN ya existe, la API suma los
 *   ejemplares al libro existente y lo informa en `meta.isbn_existente`.
 * - Edición: PATCH /api/v1/libros/{id} con los datos (JSON); la portada nueva va a
 *   POST /api/v1/libros/{id}/portada y quitarla, a DELETE del mismo recurso.
 */

import { api } from '../../api/cliente';
import { dejarAviso, obtenerSesion } from '../../api/sesion';
import { limpiarErrores, mientrasEspera, mostrarError } from '../../ui/avisos';
import { cargarEnFormulario, datosDelFormulario } from '../../ui/formulario';
import { rellenar } from '../../ui/plantillas';

const formulario = document.getElementById('form-libro');
const idLibro = formulario.dataset.idLibro;

if (obtenerSesion()) {
    formulario.addEventListener('submit', guardar);

    if (idLibro) {
        cargar();
    }
}

async function cargar() {
    try {
        const { data: libro } = await api.obtener(`/libros/${idLibro}`);

        cargarEnFormulario(formulario, libro);
        formulario.querySelector('[data-total-ejemplares]').value = libro.total_ejemplares;
        rellenar(document.querySelector('.card-header'), libro);

        if (libro.portada_url) {
            const actual = document.getElementById('portada-actual');
            actual.querySelector('img').src = libro.portada_url;
            actual.classList.remove('d-none');
        }
    } catch (error) {
        mostrarError(error);
    }
}

function guardar(evento) {
    evento.preventDefault();
    limpiarErrores(formulario);

    mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
        try {
            if (idLibro) {
                await actualizar();
                dejarAviso('Libro actualizado exitosamente.', 'success');
            } else {
                dejarAviso(await registrar(), 'success');
            }
            window.location.assign('/libros');
        } catch (error) {
            mostrarError(error, formulario);
        }
    });
}

/**
 * @returns {Promise<string>} El aviso para el listado.
 */
async function registrar() {
    const { data: libro, meta } = await api.enviar('/libros', new FormData(formulario));

    return meta.isbn_existente
        ? `El ISBN ya existía: se agregaron ${meta.ejemplares_agregados} ejemplar(es) a "${libro.titulo}".`
        : 'Libro creado exitosamente junto con sus ejemplares.';
}

async function actualizar() {
    const datos = datosDelFormulario(formulario);
    delete datos.quitar_portada;
    // Una casilla sin marcar no viaja en el formulario, pero en un PATCH un campo ausente
    // significa "sin cambios": se envía siempre, para que desmarcarla también se guarde.
    datos.destacado = formulario.destacado.checked;

    await api.modificar(`/libros/${idLibro}`, datos);

    const portada = formulario.portada.files[0];
    if (portada) {
        const archivo = new FormData();
        archivo.append('portada', portada);
        await api.enviar(`/libros/${idLibro}/portada`, archivo);
    } else if (formulario.quitar_portada?.checked) {
        await api.eliminar(`/libros/${idLibro}/portada`);
    }
}
