/**
 * Índice de informes (informes/index.blade.php). Cada número es el total (`meta.total`)
 * de un filtro de la API, pedido con una sola fila por página.
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { hoy } from '../../comun/informes';
import { mostrarError } from '../../ui/avisos';
import { rellenar } from '../../ui/plantillas';

const INDICADORES = {
    vencidos: ['/prestamos', { estado: 'vencidos' }],
    vencen_hoy: ['/prestamos', { estado: 'activos', vence: hoy() }],
    reservas_hoy: ['/reservas', { estado: 'pendientes', retiro: hoy() }],
    activos: ['/prestamos', { estado: 'activos' }],
    total: ['/prestamos', { estado: 'todos' }],
};

if (obtenerSesion()) {
    cargar();
}

async function cargar() {
    try {
        const totales = await Promise.all(Object.values(INDICADORES).map(async ([ruta, consulta]) => {
            const { meta } = await api.obtener(ruta, { ...consulta, por_pagina: 1 });
            return meta.total;
        }));

        rellenar(document.getElementById('indicadores'), Object.fromEntries(Object.keys(INDICADORES).map((clave, i) => [clave, totales[i]])));
    } catch (error) {
        mostrarError(error);
    }
}
