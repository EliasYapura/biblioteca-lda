/**
 * Libros no devueltos (informes/vencidos.blade.php): todos los préstamos vencidos, del que
 * venció antes al que venció después, con el contacto del socio.
 */

import { obtenerTodos } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { mostrarTablaDePrestamos } from '../../comun/informes';
import { mostrarError } from '../../ui/avisos';
import { fechaHora } from '../../ui/formato';
import { mostrarEstado, rellenar } from '../../ui/plantillas';

const informe = document.getElementById('informe');

if (obtenerSesion()) {
    cargar();
}

async function cargar() {
    try {
        const prestamos = await obtenerTodos('/prestamos', { estado: 'vencidos' });

        rellenar(informe, { generado: fechaHora(new Date().toISOString()), cantidad: prestamos.length });
        mostrarTablaDePrestamos(informe.querySelector('[data-tabla-prestamos]'), prestamos);
        informe.querySelector('[data-vacio]').classList.toggle('d-none', prestamos.length > 0);
        informe.querySelector('[data-con-datos]').classList.toggle('d-none', prestamos.length === 0);
        mostrarEstado(informe, 'datos');
    } catch (error) {
        mostrarEstado(informe, 'error');
        mostrarError(error);
    }
}
