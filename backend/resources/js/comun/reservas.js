/**
 * Lo que comparten las páginas de reservas: el estado como lo mostraba el mostrador
 * (Reserva::badge_estado), las fechas sin hora y el modal del retiro, que convierte la
 * reserva en préstamo (POST /api/v1/reservas/{id}/ejecucion).
 */

import { pedir } from '../api/cliente';
import { dejarAviso } from '../api/sesion';
import { mientrasEspera, mostrarError } from '../ui/avisos';

/**
 * "AAAA-MM-DD" → "dd/mm/aaaa". Las fechas de la reserva no tienen hora: se formatean como
 * texto, sin pasar por Date, para que la zona horaria no las corra un día.
 */
export function fechaDeReserva(texto) {
    if (!texto) return '';
    const [anio, mes, dia] = texto.split('-');
    return `${dia}/${mes}/${anio}`;
}

/**
 * Días entre hoy y la fecha de inicio, en valor absoluto, como el listado del mostrador.
 */
export function diasHastaElInicio(reserva) {
    const [anio, mes, dia] = reserva.fecha_inicio.split('-').map(Number);
    const inicio = new Date(anio, mes - 1, dia);
    const hoy = new Date();
    hoy.setHours(0, 0, 0, 0);
    return Math.round(Math.abs(inicio - hoy) / 86_400_000);
}

export function estaPendiente(reserva) {
    return reserva.estado === 'pendiente';
}

/**
 * @returns {{texto: string, clase: string}}
 */
export function estadoDeLaReserva(reserva) {
    if (reserva.vencida) return { texto: 'VENCIDA', clase: 'bg-danger' };
    const texto = reserva.estado.charAt(0).toUpperCase() + reserva.estado.slice(1);
    if (reserva.estado === 'pendiente') return { texto, clase: 'bg-warning text-dark' };
    if (reserva.estado === 'ejecutada') return { texto, clase: 'bg-success' };
    return { texto, clase: 'bg-secondary' };
}

/**
 * Modal de confirmación del retiro. El botón que lo abre indica la reserva en data-ruta.
 * Si sale bien, lleva al préstamo creado.
 */
export function conectarRetiro() {
    const modal = document.getElementById('modalRetirar');
    if (!modal) {
        return;
    }

    let ruta = null;
    modal.addEventListener('show.bs.modal', (evento) => {
        ruta = evento.relatedTarget?.dataset.ruta;
    });

    const formulario = modal.querySelector('form');
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();

        mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
            try {
                const { data: prestamo } = await pedir('POST', ruta);
                dejarAviso('Reserva ejecutada: se registró el préstamo correspondiente.', 'success');
                window.location.assign(`/prestamos/${prestamo.id_prestamo}`);
            } catch (error) {
                window.bootstrap.Modal.getInstance(modal)?.hide();
                mostrarError(error);
            }
        });
    });
}
