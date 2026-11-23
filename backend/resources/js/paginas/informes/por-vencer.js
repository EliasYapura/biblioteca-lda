/**
 * Préstamos por vencer (informes/por-vencer.blade.php): los préstamos sin devolver que
 * vencen en una fecha (?fecha=, por defecto hoy).
 */

import { obtenerTodos } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { hoy, mostrarTablaDePrestamos } from '../../comun/informes';
import { fechaConDia } from '../../comun/prestamos';
import { mostrarError } from '../../ui/avisos';
import { mostrarEstado, rellenar } from '../../ui/plantillas';

const informe = document.getElementById('informe');
const pedida = new URLSearchParams(window.location.search).get('fecha') ?? '';
const fecha = /^\d{4}-\d{2}-\d{2}$/.test(pedida) ? pedida : hoy();

if (obtenerSesion()) {
    document.getElementById('fecha').value = fecha;
    cargar();
}

async function cargar() {
    try {
        const prestamos = await obtenerTodos('/prestamos', { estado: 'activos', vence: fecha });

        // Los préstamos vencen a las 18:00, como muestra el resto del sistema.
        rellenar(informe, { dia: fechaConDia(`${fecha}T18:00:00`), cantidad: prestamos.length });
        mostrarTablaDePrestamos(informe.querySelector('[data-tabla-prestamos]'), prestamos);
        informe.querySelector('[data-vacio]').classList.toggle('d-none', prestamos.length > 0);
        informe.querySelector('[data-con-datos]').classList.toggle('d-none', prestamos.length === 0);
        mostrarEstado(informe, 'datos');
    } catch (error) {
        mostrarEstado(informe, 'error');
        mostrarError(error);
    }
}
