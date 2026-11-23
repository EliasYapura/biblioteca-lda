/**
 * Detalle de la reserva (reservas/show.blade.php): GET /api/v1/reservas/{id} y la ficha
 * del socio (GET /api/v1/socios/{id}) para el teléfono y el correo. Si está pendiente,
 * desde acá se registra el retiro o se cancela.
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { conectarRetiro, estadoDeLaReserva, estaPendiente, fechaDeReserva } from '../../comun/reservas';
import { mostrarError } from '../../ui/avisos';
import { conectarConfirmaciones } from '../../ui/confirmacion';
import { fechaHora, nombreCompleto } from '../../ui/formato';
import { clases, mostrarEstado, mostrarSegun, rellenar } from '../../ui/plantillas';

const ficha = document.getElementById('ficha');

if (obtenerSesion()) {
    conectarRetiro();
    conectarConfirmaciones();
    cargar();
}

async function cargar() {
    try {
        const { data: reserva } = await api.obtener(`/reservas/${ficha.dataset.idReserva}`);
        const { data: socio } = await api.obtener(`/socios/${reserva.id_socio}`);

        rellenar(ficha, reserva, {
            socio_nombre: () => nombreCompleto(socio),
            socio_dni: () => socio.dni,
            socio_telefono: () => socio.telefono,
            socio_correo: () => socio.correo,
            inicio: (r) => fechaDeReserva(r.fecha_inicio),
            fin: (r) => fechaDeReserva(r.fecha_fin),
            creacion: (r) => fechaHora(r.fecha_creacion),
            retiro: (r) => fechaHora(r.fecha_retiro),
            cancelacion: (r) => fechaHora(r.fecha_cancelacion),
        });
        mostrarSegun(ficha, reserva);

        const pendiente = estaPendiente(reserva);
        const estado = estadoDeLaReserva(reserva);
        const badge = ficha.querySelector('[data-estado-reserva]');
        badge.textContent = estado.texto;
        clases(badge, estado.clase);

        let alerta = 'alert-secondary';
        if (reserva.vencida) alerta = 'alert-danger';
        else if (pendiente) alerta = 'alert-warning';
        clases(document.getElementById('estado-reserva'), alerta);

        document.querySelectorAll('[data-pendiente]').forEach((boton) => boton.classList.toggle('d-none', !pendiente));
        document.getElementById('accion-cancelar').dataset.nombre = `de ${nombreCompleto(socio)}`;

        mostrarEstado(ficha, 'datos');
    } catch (error) {
        mostrarEstado(ficha, 'error');
        mostrarError(error);
    }
}
