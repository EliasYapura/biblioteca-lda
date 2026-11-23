/**
 * Lo que comparten los informes: la tabla de préstamos con el contacto del socio
 * (informes/_tabla-prestamos.blade.php) y la fecha de hoy en el formato de la API.
 *
 * Los informes son filtros de GET /api/v1/prestamos y /reservas (docs/api-contrato.md,
 * sección 13): no hay endpoints de informes aparte.
 */

import { fechaHora, nombreCompleto } from '../ui/formato';
import { clases, listar, mostrarSegun } from '../ui/plantillas';

/**
 * Hoy, como AAAA-MM-DD en la fecha local del navegador.
 */
export function hoy() {
    const fecha = new Date();
    return [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, '0'), String(fecha.getDate()).padStart(2, '0')].join('-');
}

/**
 * @param {HTMLTableElement} tabla
 * @param {object[]} prestamos  PrestamoResource.
 */
export function mostrarTablaDePrestamos(tabla, prestamos) {
    const conRetraso = tabla.dataset.conRetraso === '1';

    listar(tabla.querySelector('[data-lista]'), document.getElementById('fila-informe-prestamo'), prestamos, {
        calculados: {
            socio_nombre: (p) => nombreCompleto(p.socio),
            retiro: (p) => fechaHora(p.fecha_retiro),
            vencimiento: (p) => fechaHora(p.fecha_vencimiento),
        },
        ajustar: (fila, prestamo) => {
            // La plantilla trae las dos columnas finales; queda la que corresponde a la tabla.
            fila.querySelector(conRetraso ? '[data-columna="estado"]' : '[data-columna="retraso"]').remove();
            mostrarSegun(fila, prestamo);

            const badge = fila.querySelector('[data-estado-prestamo]');
            if (badge) {
                badge.textContent = prestamo.vencido ? 'Vencido' : 'Activo';
                clases(badge, prestamo.vencido ? 'bg-danger' : 'bg-warning text-dark');
            }
        },
    });
}
