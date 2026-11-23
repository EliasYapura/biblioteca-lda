/**
 * Cliente de la API para la interfaz web (docs/api-contrato.md).
 *
 * Todas las páginas piden y modifican los datos por acá: agrega el token, arma el cuerpo
 * (JSON o multipart) y convierte cualquier error en un ErrorApi con el formato común
 * { mensaje, codigo, errores?, motivos? }.
 *
 * Un 401 en un pedido con sesión significa que el token venció o fue revocado: se borra
 * la sesión y se vuelve a la página de ingreso.
 */

import { borrarSesion, dejarAviso, obtenerSesion } from './sesion';

const BASE = '/api/v1';

/** Igual que ListadoRequest::POR_PAGINA_MAXIMO. */
const POR_PAGINA_MAXIMA = 50;

export const RUTA_INGRESO = '/login';

export class ErrorApi extends Error {
    /**
     * @param {number} estado  Código HTTP, o 0 si no hubo respuesta.
     * @param {{mensaje?: string, codigo?: string, errores?: object, motivos?: string[]}} cuerpo
     */
    constructor(estado, cuerpo = {}) {
        super(cuerpo.mensaje ?? 'No se pudo completar la operación.');
        this.name = 'ErrorApi';
        this.estado = estado;
        this.codigo = cuerpo.codigo ?? 'error_http';
        this.errores = cuerpo.errores ?? {};
        this.motivos = cuerpo.motivos ?? [];
    }

    get esValidacion() {
        return this.estado === 422;
    }
}

/**
 * Hace un pedido a la API.
 *
 * @param {string} metodo  GET, POST, PATCH, PUT o DELETE.
 * @param {string} ruta    Ruta dentro de /api/v1, por ejemplo '/socios'.
 * @param {object} opciones
 * @param {object|FormData} [opciones.cuerpo]   Objeto (va como JSON) o FormData (multipart).
 * @param {object} [opciones.consulta]          Parámetros de la URL; se omiten los vacíos.
 * @param {boolean} [opciones.conSesion=true]   false para el ingreso: no envía el token, y un
 *                                              401 ahí no es una sesión vencida sino
 *                                              credenciales inválidas.
 * @param {boolean} [opciones.irAlIngresoSiVence]  Con un 401, llevar a la página de ingreso.
 *                                              Por omisión, sí en los pedidos con sesión.
 * @param {'json'|'blob'} [opciones.respuesta='json']
 * @returns {Promise<any>} El cuerpo de la respuesta, o null si es 204.
 */
export async function pedir(metodo, ruta, {
    cuerpo, consulta, conSesion = true, irAlIngresoSiVence = conSesion, respuesta = 'json',
} = {}) {
    const url = new URL(BASE + ruta, window.location.origin);
    Object.entries(consulta ?? {}).forEach(([clave, valor]) => {
        if (valor !== undefined && valor !== null && valor !== '') {
            url.searchParams.set(clave, valor);
        }
    });

    const encabezados = { Accept: 'application/json' };
    const token = obtenerSesion()?.token;
    if (conSesion && token) {
        encabezados.Authorization = `Bearer ${token}`;
    }

    let body;
    if (cuerpo instanceof FormData) {
        body = cuerpo;
    } else if (cuerpo !== undefined) {
        encabezados['Content-Type'] = 'application/json';
        body = JSON.stringify(cuerpo);
    }

    let resultado;
    try {
        resultado = await fetch(url, { method: metodo, headers: encabezados, body });
    } catch {
        throw new ErrorApi(0, {
            mensaje: 'No se pudo conectar con el servidor. Revisar la conexión y volver a intentar.',
            codigo: 'sin_conexion',
        });
    }

    if (resultado.status === 401 && irAlIngresoSiVence) {
        sesionVencida();
        throw new ErrorApi(401, await leerJson(resultado));
    }

    if (!resultado.ok) {
        throw new ErrorApi(resultado.status, await leerJson(resultado));
    }

    if (resultado.status === 204) {
        return null;
    }

    return respuesta === 'blob' ? resultado.blob() : leerJson(resultado);
}

export const api = {
    obtener: (ruta, consulta) => pedir('GET', ruta, { consulta }),
    enviar: (ruta, cuerpo, opciones = {}) => pedir('POST', ruta, { ...opciones, cuerpo }),
    modificar: (ruta, cuerpo) => pedir('PATCH', ruta, { cuerpo }),
    reemplazar: (ruta, cuerpo) => pedir('PUT', ruta, { cuerpo }),
    eliminar: (ruta, cuerpo) => pedir('DELETE', ruta, { cuerpo }),
    /** Imagen protegida: una etiqueta <img> no puede enviar el token, así que se pide como blob. */
    archivo: (ruta) => pedir('GET', ruta, { respuesta: 'blob' }),
};

/**
 * Todos los elementos de un listado paginado, página por página: para los informes, que
 * se imprimen completos.
 *
 * @param {string} ruta
 * @param {object} [consulta]
 * @returns {Promise<object[]>}
 */
export async function obtenerTodos(ruta, consulta = {}) {
    const elementos = [];
    let pagina = 1;
    let ultima = 1;

    do {
        const { data, meta } = await api.obtener(ruta, { ...consulta, page: pagina, por_pagina: POR_PAGINA_MAXIMA });
        elementos.push(...data);
        ultima = meta.last_page;
        pagina++;
    } while (pagina <= ultima);

    return elementos;
}

/**
 * Lleva a la página de ingreso. `motivo` se muestra allí como aviso.
 */
export function irAlIngreso(motivo) {
    if (motivo) {
        dejarAviso(motivo, 'warning');
    }
    window.location.replace(RUTA_INGRESO);
}

function sesionVencida() {
    borrarSesion();
    irAlIngreso('La sesión venció o se cerró. Es necesario ingresar de nuevo.');
}

async function leerJson(resultado) {
    try {
        return await resultado.json();
    } catch {
        return {};
    }
}
