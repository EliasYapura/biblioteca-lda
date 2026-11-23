/**
 * Nuevo préstamo (prestamos/create.blade.php): socio, ejemplar y tipo, y
 * POST /api/v1/prestamos. Si alguna regla lo impide (límite de 3, préstamos vencidos,
 * sanción, etc.), la API responde 409 con los motivos.
 */

import { api } from '../../api/cliente';
import { dejarAviso, obtenerSesion } from '../../api/sesion';
import { conectarSeleccion } from '../../comun/seleccion';
import { mientrasEspera, mostrarError } from '../../ui/avisos';
import { datosDelFormulario } from '../../ui/formulario';
import { fechaHora } from '../../ui/formato';

const formulario = document.getElementById('form-prestamo');

if (obtenerSesion()) {
    const seleccion = conectarSeleccion(formulario, 'prestamo');

    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        if (!seleccion.completa()) {
            return;
        }

        mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
            try {
                const { data } = await api.enviar('/prestamos', datosDelFormulario(formulario));
                dejarAviso(`Préstamo registrado correctamente. Vence el ${fechaHora(data.fecha_vencimiento)}.`, 'success');
                window.location.assign(`/prestamos/${data.id_prestamo}`);
            } catch (error) {
                mostrarError(error, formulario);
            }
        });
    });
}
