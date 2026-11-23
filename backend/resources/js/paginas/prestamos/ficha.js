/**
 * Detalle del préstamo (prestamos/show.blade.php): GET /api/v1/prestamos/{id} y la ficha
 * del socio (GET /api/v1/socios/{id}) para el teléfono, el correo y la sanción. Desde acá
 * se renueva o se va a la devolución.
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { conectarRenovacion, estaActivo, fechaConDia, motivoNoRenovable, mostrarInfo } from '../../comun/prestamos';
import { mostrarError } from '../../ui/avisos';
import { fechaHora } from '../../ui/formato';
import { clases, mostrarEstado, rellenar } from '../../ui/plantillas';

const ficha = document.getElementById('ficha');

if (obtenerSesion()) {
    conectarRenovacion();
    cargar();
}

async function cargar() {
    try {
        const { data: prestamo } = await api.obtener(`/prestamos/${ficha.dataset.idPrestamo}`);
        const { data: socio } = await api.obtener(`/socios/${prestamo.id_socio}`);

        mostrarInfo(ficha, prestamo, socio);
        mostrarEstadoDelPrestamo(prestamo);

        const activo = estaActivo(prestamo);
        document.getElementById('accion-devolver').classList.toggle('d-none', !activo);
        document.getElementById('accion-renovar').classList.toggle('d-none', motivoNoRenovable(prestamo) !== null);

        const devolucion = document.getElementById('devolucion');
        devolucion.classList.toggle('d-none', activo);
        rellenar(devolucion, {
            devuelto: fechaConDia(prestamo.fecha_devolucion),
            observacion_devolucion: prestamo.observacion_devolucion || '-',
        });

        mostrarEstado(ficha, 'datos');
    } catch (error) {
        mostrarEstado(ficha, 'error');
        mostrarError(error);
    }
}

function mostrarEstadoDelPrestamo(prestamo) {
    const caja = document.getElementById('estado-prestamo');
    let clase;
    let icono;
    let texto;
    let detalle = '';

    if (prestamo.vencido) {
        [clase, icono] = ['alert-danger', 'bi-exclamation-triangle-fill'];
        texto = `Préstamo vencido hace ${prestamo.dias_retraso} día(s).`;
    } else if (estaActivo(prestamo)) {
        [clase, icono] = ['alert-warning', 'bi-clock'];
        texto = 'Préstamo activo.';
        const motivo = motivoNoRenovable(prestamo);
        detalle = motivo ? `(${motivo})` : '';
    } else {
        [clase, icono] = ['alert-success', 'bi-check-circle'];
        texto = `Préstamo devuelto el ${fechaHora(prestamo.fecha_devolucion)}.`;
        if (prestamo.dias_retraso > 0) {
            detalle = `Se devolvió con ${prestamo.dias_retraso} día(s) de retraso.`;
        }
    }

    clases(caja, clase);
    clases(caja.querySelector('.bi'), icono);
    caja.querySelector('[data-texto]').textContent = texto;
    const detalleEl = caja.querySelector('[data-detalle]');
    detalleEl.textContent = detalle;
    detalleEl.classList.toggle('text-danger', !estaActivo(prestamo) && prestamo.dias_retraso > 0);
}
