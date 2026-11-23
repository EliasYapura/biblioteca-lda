/**
 * Reservas del día (informes/reservas-dia.blade.php): las reservas pendientes cuyo retiro
 * es hoy, con el contacto del socio.
 */

import { obtenerTodos } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { hoy } from '../../comun/informes';
import { fechaConDia } from '../../comun/prestamos';
import { fechaDeReserva } from '../../comun/reservas';
import { mostrarError } from '../../ui/avisos';
import { nombreCompleto } from '../../ui/formato';
import { listar, mostrarEstado, rellenar } from '../../ui/plantillas';

const informe = document.getElementById('informe');

if (obtenerSesion()) {
    cargar();
}

async function cargar() {
    try {
        const reservas = await obtenerTodos('/reservas', { estado: 'pendientes', retiro: hoy() });

        rellenar(informe, { hoy: fechaConDia(new Date().toISOString()), cantidad: reservas.length });
        listar(informe.querySelector('[data-lista]'), document.getElementById('fila-reserva-dia'), reservas, {
            calculados: {
                socio_nombre: (r) => nombreCompleto(r.socio),
                fin: (r) => fechaDeReserva(r.fecha_fin),
            },
        });
        informe.querySelector('[data-vacio]').classList.toggle('d-none', reservas.length > 0);
        informe.querySelector('[data-con-datos]').classList.toggle('d-none', reservas.length === 0);
        mostrarEstado(informe, 'datos');
    } catch (error) {
        mostrarEstado(informe, 'error');
        mostrarError(error);
    }
}
