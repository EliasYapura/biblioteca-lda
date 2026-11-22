/**
 * Ejemplares de un libro (ejemplares/index.blade.php), por la API:
 *   - listado y estadísticas: GET /api/v1/libros/{id}/ejemplares;
 *   - alta: POST /api/v1/libros/{id}/ejemplares;
 *   - observación: PATCH /api/v1/ejemplares/{id};
 *   - baja con motivo: DELETE /api/v1/ejemplares/{id}.
 */

import { api } from '../../api/cliente';
import { dejarAviso, obtenerSesion } from '../../api/sesion';
import { estadoDelEjemplar, mostrarEstadisticas } from '../../comun/ejemplares';
import { limpiarErrores, mientrasEspera, mostrarError } from '../../ui/avisos';
import { conectarConfirmaciones } from '../../ui/confirmacion';
import { datosDelFormulario } from '../../ui/formulario';
import { fecha } from '../../ui/formato';
import { clases, listar, mostrarEstado, rellenar } from '../../ui/plantillas';

const pagina = document.getElementById('pagina-ejemplares');
const idLibro = pagina.dataset.idLibro;

if (obtenerSesion()) {
    conectarConfirmaciones();
    conectarFormularios();
    cargar();
}

async function cargar() {
    const listado = document.getElementById('listado');

    try {
        const [{ data: libro }, { data: ejemplares }] = await Promise.all([
            api.obtener(`/libros/${idLibro}`),
            api.obtener(`/libros/${idLibro}/ejemplares`),
        ]);

        rellenar(document.getElementById('libro'), libro);
        mostrarEstadisticas(pagina, libro.total_ejemplares, ejemplares);
        sugerirCodigo(libro.isbn, ejemplares.length);

        listar(listado.querySelector('[data-lista]'), document.getElementById('fila-ejemplar'), ejemplares, {
            calculados: {
                estado_etiqueta: (e) => estadoDelEjemplar(e.estado).etiqueta,
                alta: (e) => fecha(e.fecha_alta),
            },
            ajustar: (fila, ejemplar) => {
                clases(fila.querySelector('[data-estado-ejemplar]'), estadoDelEjemplar(ejemplar.estado).clase);

                const editar = fila.querySelector('[data-bs-target="#modalEditar"]');
                editar.dataset.ruta = `/ejemplares/${ejemplar.id_ejemplar}`;
                editar.dataset.codigo = ejemplar.codigo_ejemplar;
                editar.dataset.observacion = ejemplar.observacion ?? '';

                const disponible = ejemplar.estado === 'disponible';
                const baja = fila.querySelector('[data-baja]');
                baja.classList.toggle('d-none', !disponible);
                baja.dataset.ruta = `/ejemplares/${ejemplar.id_ejemplar}`;
                baja.dataset.nombre = ejemplar.codigo_ejemplar;
                fila.querySelector('[data-sin-baja]').classList.toggle('d-none', disponible);
            },
        });
        mostrarEstado(listado, ejemplares.length > 0 ? 'datos' : 'vacio');
    } catch (error) {
        mostrarEstado(listado, 'error');
        mostrarError(error);
    }
}

/**
 * Propone el código siguiente con el formato del alta del libro (ISBN-001, ISBN-002…).
 */
function sugerirCodigo(isbn, cantidad) {
    document.getElementById('codigo_ejemplar').placeholder = `${isbn}-${String(cantidad + 1).padStart(3, '0')}`;
}

function conectarFormularios() {
    const nuevo = document.getElementById('form-nuevo');
    document.getElementById('modalNuevo').addEventListener('show.bs.modal', () => {
        nuevo.reset();
        limpiarErrores(nuevo);
    });
    enviarYRecargar(nuevo, () => api.enviar(`/libros/${idLibro}/ejemplares`, datosDelFormulario(nuevo)), 'Ejemplar creado exitosamente.');

    const editar = document.getElementById('form-editar');
    let ruta = null;
    document.getElementById('modalEditar').addEventListener('show.bs.modal', (evento) => {
        const boton = evento.relatedTarget;
        ruta = boton.dataset.ruta;
        limpiarErrores(editar);
        document.getElementById('codigo_editar').value = boton.dataset.codigo;
        editar.observacion.value = boton.dataset.observacion;
    });
    enviarYRecargar(editar, () => api.modificar(ruta, datosDelFormulario(editar)), 'Ejemplar actualizado exitosamente.');
}

/**
 * Envía el formulario de un modal; si sale bien, recarga la página con el aviso. Los
 * errores de validación quedan junto a cada campo, dentro del modal.
 */
function enviarYRecargar(formulario, enviar, exito) {
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        limpiarErrores(formulario);

        mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
            try {
                await enviar();
            } catch (error) {
                if (!error.esValidacion) {
                    window.bootstrap.Modal.getInstance(formulario.closest('.modal'))?.hide();
                }
                mostrarError(error, formulario);
                return;
            }

            dejarAviso(exito, 'success');
            window.location.reload();
        });
    });
}
