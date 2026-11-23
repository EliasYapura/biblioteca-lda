/**
 * Pasos 1 y 2 de los formularios de préstamo y reserva (partials/seleccion-socio-libro):
 * buscar y elegir un socio, y después un libro y uno de sus ejemplares disponibles.
 * Reemplaza assets/js/prestamo_nuevo.js y reserva_nuevo.js del legacy.
 *
 * Busca por la API:
 *   - socios: GET /api/v1/socios?buscar=
 *   - libros con ejemplares disponibles: GET /api/v1/libros?buscar=&disponibles=1
 *   - ejemplares disponibles: GET /api/v1/libros/{id}/ejemplares?estado=disponible
 *
 * Modos:
 *   - "prestamo": se asigna el primer ejemplar disponible.
 *   - "reserva": se listan los ejemplares disponibles para elegir uno.
 *
 * Los resultados se construyen con textContent (no innerHTML) para evitar XSS.
 */

import { api } from '../api/cliente';
import { mostrarAviso, mostrarError } from '../ui/avisos';

const MINIMO_CARACTERES = 3;
const ESPERA_MS = 400;
const RESULTADOS = 10;

/**
 * @param {HTMLFormElement} formulario
 * @param {'prestamo'|'reserva'} modo
 */
export function conectarSeleccion(formulario, modo) {
    const $ = (id) => document.getElementById(id);
    const mostrar = (id, visible) => $(id)?.classList.toggle('d-none', !visible);

    // ====================================
    // PASO 1: SOCIO
    // ====================================
    buscador($('buscar_socio'), $('resultados_socio'), async (termino) => {
        const { data } = await api.obtener('/socios', { buscar: termino, por_pagina: RESULTADOS });
        return data;
    }, (socio) => {
        const sancionado = socio.estado_cuenta.sancionado;
        const item = elemento('button', `list-group-item list-group-item-action${sancionado ? ' list-group-item-danger' : ''}`);
        item.type = 'button';
        item.append(elemento('strong', '', `${socio.apellido}, ${socio.nombres}`));
        if (sancionado) {
            item.append(' ', elemento('span', 'badge bg-danger', 'SANCIONADO'));
        }
        item.append(elemento('br'), elemento('small', '', `DNI: ${socio.dni} | Préstamos activos: ${socio.prestamos_activos}`));
        item.addEventListener('click', () => seleccionarSocio(socio));
        return item;
    }, 'No se encontraron socios');

    function seleccionarSocio(socio) {
        $('id_socio').value = socio.id_socio;
        $('socio_nombre').textContent = `${socio.apellido}, ${socio.nombres}`;
        $('socio_dni').textContent = socio.dni;
        $('socio_prestamos').textContent = socio.prestamos_activos;
        mostrar('socio_sancionado', socio.estado_cuenta.sancionado);

        $('buscar_socio').value = '';
        mostrar('resultados_socio', false);
        mostrar('busqueda_socio', false);
        mostrar('socio_seleccionado', true);
        mostrar('paso_libro', true);
    }

    $('cambiar_socio').addEventListener('click', () => {
        $('id_socio').value = '';
        mostrar('socio_seleccionado', false);
        mostrar('busqueda_socio', true);
        mostrar('paso_libro', false);
        limpiarLibro();
    });

    // ====================================
    // PASO 2: LIBRO Y EJEMPLAR
    // ====================================
    buscador($('buscar_libro'), $('resultados_libro'), async (termino) => {
        const { data } = await api.obtener('/libros', { buscar: termino, disponibles: 1, por_pagina: RESULTADOS });
        return data;
    }, (libro) => {
        const item = elemento('button', 'list-group-item list-group-item-action');
        item.type = 'button';
        item.append(
            elemento('strong', '', libro.titulo),
            elemento('br'),
            elemento('small', '', `${libro.autor} | ISBN: ${libro.isbn}`),
            elemento('br'),
            elemento('span', 'badge bg-success', `Disponibles: ${libro.ejemplares_disponibles}`),
        );
        item.addEventListener('click', () => seleccionarLibro(libro));
        return item;
    }, 'No se encontraron libros con ejemplares disponibles');

    async function seleccionarLibro(libro) {
        let ejemplares;
        try {
            ({ data: ejemplares } = await api.obtener(`/libros/${libro.id_libro}/ejemplares`, { estado: 'disponible' }));
        } catch (error) {
            mostrarError(error);
            return;
        }

        if (ejemplares.length === 0) {
            mostrarAviso('Este libro no tiene ejemplares disponibles en este momento.', 'warning');
            return;
        }

        $('libro_titulo').textContent = libro.titulo;
        $('libro_autor').textContent = libro.autor;
        $('libro_isbn').textContent = libro.isbn;

        if (modo === 'prestamo') {
            elegirEjemplar(ejemplares[0]);
        } else {
            listarEjemplares(ejemplares);
        }

        $('buscar_libro').value = '';
        mostrar('resultados_libro', false);
        mostrar('busqueda_libro', false);
        mostrar('libro_seleccionado', true);
    }

    function listarEjemplares(ejemplares) {
        const lista = $('lista_ejemplares');
        lista.replaceChildren();

        ejemplares.forEach((ejemplar, indice) => {
            const contenedor = elemento('div', 'form-check');
            const radio = elemento('input', 'form-check-input');
            radio.type = 'radio';
            radio.name = 'opcion_ejemplar';
            radio.id = `ejemplar_${ejemplar.id_ejemplar}`;
            radio.addEventListener('change', () => elegirEjemplar(ejemplar));

            const etiqueta = elemento('label', 'form-check-label');
            etiqueta.htmlFor = radio.id;
            etiqueta.append(elemento('code', '', ejemplar.codigo_ejemplar), ` — ${ejemplar.observacion ?? ''}`);

            contenedor.append(radio, etiqueta);
            lista.append(contenedor);

            if (indice === 0) {
                radio.checked = true;
                elegirEjemplar(ejemplar);
            }
        });
        mostrar('elegir_ejemplar', true);
    }

    function elegirEjemplar(ejemplar) {
        $('id_ejemplar').value = ejemplar.id_ejemplar;
        $('ejemplar_codigo').textContent = ejemplar.codigo_ejemplar;
        mostrar('paso_final', true);
    }

    function limpiarLibro() {
        $('id_ejemplar').value = '';
        $('buscar_libro').value = '';
        mostrar('libro_seleccionado', false);
        mostrar('busqueda_libro', true);
        mostrar('paso_final', false);
        mostrar('elegir_ejemplar', false);
    }

    $('cambiar_libro').addEventListener('click', limpiarLibro);

    return {
        /**
         * `true` si hay socio y ejemplar elegidos; si no, lo marca y devuelve `false`.
         */
        completa() {
            if ($('id_socio').value && $('id_ejemplar').value) {
                return true;
            }
            mostrarAviso('Falta seleccionar un socio y un ejemplar.', 'warning');
            return false;
        },
    };
}

/**
 * Conecta un campo de búsqueda, con espera entre teclas, a un contenedor de resultados.
 */
function buscador(campo, contenedor, buscar, renderizar, textoVacio) {
    let temporizador = null;
    let ultima = 0;

    campo.addEventListener('input', () => {
        const termino = campo.value.trim();
        clearTimeout(temporizador);

        if (termino.length < MINIMO_CARACTERES) {
            contenedor.classList.add('d-none');
            return;
        }

        temporizador = setTimeout(async () => {
            const esta = ++ultima;
            try {
                const items = await buscar(termino);
                // Si mientras tanto se escribió otra búsqueda, se descarta esta respuesta.
                if (esta !== ultima) {
                    return;
                }
                contenedor.replaceChildren(...(items.length === 0
                    ? [elemento('div', 'list-group-item text-muted', textoVacio)]
                    : items.map(renderizar)));
                contenedor.classList.remove('d-none');
            } catch (error) {
                mostrarError(error);
            }
        }, ESPERA_MS);
    });
}

function elemento(tag, clases, texto) {
    const el = document.createElement(tag);
    if (clases) {
        el.className = clases;
    }
    if (texto !== undefined) {
        el.textContent = texto;
    }
    return el;
}
