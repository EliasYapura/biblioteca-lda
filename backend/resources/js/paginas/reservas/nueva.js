/**
 * Nueva reserva del personal (reservas/create.blade.php): socio, ejemplar y fechas, y
 * POST /api/v1/reservas. Las reglas (un ejemplar por libro, socio sancionado, etc.) las
 * verifica la API y responde 409 con los motivos.
 */

import { api } from '../../api/cliente';
import { dejarAviso, obtenerSesion } from '../../api/sesion';
import { conectarSeleccion } from '../../comun/seleccion';
import { limpiarErrores, mientrasEspera, mostrarError } from '../../ui/avisos';

const formulario = document.getElementById('form-reserva');

if (obtenerSesion()) {
    const seleccion = conectarSeleccion(formulario, 'reserva');

    // Lo mínimo que acepta la API: desde hoy. Calculado en el navegador, con su fecha local.
    const hoy = new Date();
    const minimo = [hoy.getFullYear(), String(hoy.getMonth() + 1).padStart(2, '0'), String(hoy.getDate()).padStart(2, '0')].join('-');
    formulario.fecha_inicio.min = minimo;
    formulario.fecha_fin.min = minimo;

    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        limpiarErrores(formulario);
        if (!seleccion.completa()) {
            return;
        }

        mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
            try {
                await api.enviar('/reservas', {
                    id_socio: Number(formulario.id_socio.value),
                    id_ejemplar: Number(formulario.id_ejemplar.value),
                    fecha_inicio: formulario.fecha_inicio.value,
                    fecha_fin: formulario.fecha_fin.value,
                });
                dejarAviso('Reserva registrada correctamente.', 'success');
                window.location.assign('/reservas');
            } catch (error) {
                mostrarError(error, formulario);
            }
        });
    });
}
