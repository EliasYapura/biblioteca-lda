/**
 * Devolución (prestamos/devolucion.blade.php): muestra el préstamo y registra la
 * devolución con POST /api/v1/prestamos/{id}/devolucion. Si se devuelve fuera de término,
 * la API sanciona al socio y lo informa en `meta.sancion_registrada`.
 */

import { api } from '../../api/cliente';
import { dejarAviso, obtenerSesion } from '../../api/sesion';
import { estaActivo, mostrarInfo } from '../../comun/prestamos';
import { limpiarErrores, marcarErrores, mientrasEspera, mostrarError } from '../../ui/avisos';
import { mostrarEstado, mostrarSegun } from '../../ui/plantillas';

const pagina = document.getElementById('pagina-devolucion');
const idPrestamo = pagina.dataset.idPrestamo;
const formulario = document.getElementById('form-devolucion');
let vencido = false;

if (obtenerSesion()) {
    formulario.addEventListener('submit', registrar);
    cargar();
}

async function cargar() {
    try {
        const { data: prestamo } = await api.obtener(`/prestamos/${idPrestamo}`);

        if (!estaActivo(prestamo)) {
            dejarAviso('El préstamo no está activo.', 'danger');
            window.location.replace(`/prestamos/${idPrestamo}`);
            return;
        }

        const [{ data: socio }, { data: ejemplares }] = await Promise.all([
            api.obtener(`/socios/${prestamo.id_socio}`),
            api.obtener(`/libros/${prestamo.libro.id_libro}/ejemplares`),
        ]);

        vencido = prestamo.vencido;
        // mostrarInfo completa toda la página, también los días de retraso del aviso.
        mostrarInfo(pagina, prestamo, socio);
        mostrarSegun(pagina, prestamo);

        // Se propone la observación actual del ejemplar, como hacía el mostrador.
        const ejemplar = ejemplares.find((e) => e.id_ejemplar === prestamo.id_ejemplar);
        formulario.observacion.value = ejemplar?.observacion ?? '';

        mostrarEstado(pagina, 'datos');
    } catch (error) {
        mostrarEstado(pagina, 'error');
        mostrarError(error);
    }
}

function registrar(evento) {
    evento.preventDefault();
    limpiarErrores(formulario);

    if (vencido && !formulario.confirmar_sancion.checked) {
        marcarErrores(formulario, { confirmar_sancion: ['Falta confirmar que el socio será sancionado.'] });
        return;
    }

    mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
        try {
            const { meta } = await api.enviar(`/prestamos/${idPrestamo}/devolucion`, {
                observacion: formulario.observacion.value.trim() || null,
            });

            if (meta.sancion_registrada) {
                dejarAviso('Préstamo devuelto correctamente. ATENCIÓN: el socio fue sancionado por devolución fuera de '
                    + 'término y no podrá realizar nuevos préstamos ni reservas.', 'warning');
            } else {
                dejarAviso('Préstamo devuelto correctamente.', 'success');
            }
            window.location.assign('/prestamos');
        } catch (error) {
            mostrarError(error, formulario);
        }
    });
}
