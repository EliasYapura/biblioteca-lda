/**
 * Nueva reserva del socio (portal/nueva-reserva.blade.php):
 *   - libros con ejemplares disponibles: GET /api/v1/catalogo/libros?disponibles=1;
 *   - ejemplares disponibles del libro: GET /api/v1/catalogo/libros/{id}/circulacion;
 *   - alta: POST /api/v1/reservas con el ejemplar y la fecha de retiro. La fecha de fin
 *     la calcula el servidor (7 días hábiles); acá sólo se muestra una vista previa.
 */

import { api, obtenerTodos } from '../../api/cliente';
import { dejarAviso, obtenerSesion } from '../../api/sesion';
import { mostrarEstadoDeLaCuenta } from '../../comun/portal';
import { limpiarErrores, mientrasEspera, mostrarError } from '../../ui/avisos';

const DIAS_HABILES = 7;

const formulario = document.getElementById('form-reserva');

if (obtenerSesion()) {
    cargar();
}

async function cargar() {
    try {
        const { data: cuenta } = await api.obtener('/cuenta');
        const resumen = cuenta.socio.estado_cuenta.resumen;

        // Si no puede operar, sólo se ve el aviso con el motivo, como antes.
        if (!resumen.puede_operar) {
            mostrarEstadoDeLaCuenta(resumen);
            return;
        }
        document.getElementById('formulario-reserva').classList.remove('d-none');

        const libros = await obtenerTodos('/catalogo/libros', { disponibles: 1, orden: 'titulo' });
        formulario.querySelector('#id_libro').append(...libros.map((libro) => new Option(`${libro.titulo} — ${libro.autor}`, libro.id_libro)));

        formulario.fecha_inicio.min = aTexto(sumarDias(new Date(), 1));
        formulario.querySelector('#id_libro').addEventListener('change', cargarEjemplares);
        formulario.fecha_inicio.addEventListener('change', mostrarFin);
        formulario.addEventListener('submit', guardar);
    } catch (error) {
        mostrarError(error);
    }
}

async function cargarEjemplares(evento) {
    const idLibro = evento.target.value;
    const ejemplar = formulario.id_ejemplar;

    ejemplar.replaceChildren(new Option(idLibro ? 'Cargando...' : 'Primero, seleccionar un libro', ''));
    ejemplar.disabled = true;
    if (!idLibro) {
        return;
    }

    try {
        const { data } = await api.obtener(`/catalogo/libros/${idLibro}/circulacion`);
        const ejemplares = data.ejemplares ?? [];
        ejemplar.replaceChildren(new Option(ejemplares.length ? 'Seleccionar un ejemplar...' : 'No hay ejemplares disponibles', ''));
        ejemplares.forEach((e) => ejemplar.add(new Option(e.codigo_ejemplar, e.id_ejemplar)));
        ejemplar.disabled = ejemplares.length === 0;
    } catch (error) {
        mostrarError(error);
    }
}

/**
 * Vista previa de la fecha de fin: 7 días hábiles (lunes a viernes) después del retiro.
 */
function mostrarFin() {
    const valor = formulario.fecha_inicio.value;
    if (!valor) {
        document.getElementById('fecha_fin').value = '';
        return;
    }

    const [anio, mes, dia] = valor.split('-').map(Number);
    const fecha = new Date(anio, mes - 1, dia);
    let habiles = 0;
    while (habiles < DIAS_HABILES) {
        fecha.setDate(fecha.getDate() + 1);
        if (fecha.getDay() !== 0 && fecha.getDay() !== 6) {
            habiles++;
        }
    }
    document.getElementById('fecha_fin').value = aTexto(fecha);
}

function guardar(evento) {
    evento.preventDefault();
    limpiarErrores(formulario);

    mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
        try {
            await api.enviar('/reservas', {
                id_ejemplar: formulario.id_ejemplar.value ? Number(formulario.id_ejemplar.value) : null,
                fecha_inicio: formulario.fecha_inicio.value,
            });
            dejarAviso('Reserva registrada. El libro se retira en la fecha de inicio seleccionada.', 'success');
            window.location.assign('/mi-cuenta/reservas');
        } catch (error) {
            mostrarError(error, formulario);
        }
    });
}

function sumarDias(fecha, dias) {
    const copia = new Date(fecha);
    copia.setDate(copia.getDate() + dias);
    return copia;
}

/**
 * AAAA-MM-DD en la fecha local, sin pasar por UTC (toISOString la podría correr un día).
 */
function aTexto(fecha) {
    return [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, '0'), String(fecha.getDate()).padStart(2, '0')].join('-');
}
