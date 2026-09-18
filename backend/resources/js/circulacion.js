/**
 * Búsqueda dinámica de socio, libro y ejemplar en los formularios de préstamo y reserva
 * (reemplaza assets/js/prestamo_nuevo.js y reserva_nuevo.js del legacy).
 *
 * El formulario declara con data-attributes las URLs de búsqueda y el modo:
 *   data-modo="prestamo"  → se asigna automáticamente el primer ejemplar disponible.
 *   data-modo="reserva"   → se listan los ejemplares disponibles para elegir uno.
 *
 * Los resultados se construyen con textContent (no innerHTML) para evitar XSS.
 */

const MINIMO_CARACTERES = 3;
const ESPERA_MS = 400;

const form = document.querySelector('form[data-modo]');

if (form) {
    const modo = form.dataset.modo;
    const $ = (id) => document.getElementById(id);

    const mostrar = (id, visible) => $(id).classList.toggle('d-none', !visible);

    function crearElemento(tag, clases, texto) {
        const el = document.createElement(tag);
        if (clases) el.className = clases;
        if (texto !== undefined) el.textContent = texto;
        return el;
    }

    async function obtenerJson(url) {
        const respuesta = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!respuesta.ok) throw new Error(`Error ${respuesta.status}`);
        return respuesta.json();
    }

    /**
     * Conecta un input de búsqueda con debounce a un contenedor de resultados.
     */
    function buscador(inputId, resultadosId, url, renderizar, textoVacio) {
        let temporizador = null;
        const contenedor = $(resultadosId);

        $(inputId).addEventListener('input', (event) => {
            const termino = event.target.value.trim();
            clearTimeout(temporizador);

            if (termino.length < MINIMO_CARACTERES) {
                mostrar(resultadosId, false);
                return;
            }

            temporizador = setTimeout(async () => {
                try {
                    const items = await obtenerJson(`${url}?q=${encodeURIComponent(termino)}`);
                    contenedor.replaceChildren();

                    if (items.length === 0) {
                        contenedor.append(crearElemento('div', 'list-group-item text-muted', textoVacio));
                    }
                    items.forEach((item) => contenedor.append(renderizar(item)));
                    mostrar(resultadosId, true);
                } catch (error) {
                    console.error(error);
                }
            }, ESPERA_MS);
        });
    }

    // ====================================
    // PASO 1: SOCIO
    // ====================================
    buscador('buscar_socio', 'resultados_socio', form.dataset.urlSocios, (socio) => {
        const item = crearElemento('button', 'list-group-item list-group-item-action' + (socio.sancionado ? ' list-group-item-danger' : ''));
        item.type = 'button';
        item.append(crearElemento('strong', '', `${socio.apellido}, ${socio.nombres}`));
        if (socio.sancionado) {
            item.append(' ', crearElemento('span', 'badge bg-danger', 'SANCIONADO'));
        }
        item.append(crearElemento('br'), crearElemento('small', '', `DNI: ${socio.dni} | Préstamos activos: ${socio.prestamos_activos}`));
        item.addEventListener('click', () => seleccionarSocio(socio));
        return item;
    }, 'No se encontraron socios');

    function seleccionarSocio(socio) {
        $('id_socio').value = socio.id_socio;
        $('socio_nombre').textContent = `${socio.apellido}, ${socio.nombres}`;
        $('socio_dni').textContent = socio.dni;
        $('socio_prestamos').textContent = socio.prestamos_activos;
        mostrar('socio_sancionado', socio.sancionado);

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
    buscador('buscar_libro', 'resultados_libro', form.dataset.urlLibros, (libro) => {
        const item = crearElemento('button', 'list-group-item list-group-item-action');
        item.type = 'button';
        item.append(
            crearElemento('strong', '', libro.titulo),
            crearElemento('br'),
            crearElemento('small', '', `${libro.autor} | ISBN: ${libro.isbn}`),
            crearElemento('br'),
            crearElemento('span', 'badge bg-success', `Disponibles: ${libro.ejemplares_disponibles}`),
        );
        item.addEventListener('click', () => seleccionarLibro(libro));
        return item;
    }, 'No se encontraron libros con ejemplares disponibles');

    async function seleccionarLibro(libro) {
        let ejemplares;
        try {
            ejemplares = await obtenerJson(form.dataset.urlEjemplares.replace('__LIBRO__', libro.id_libro));
        } catch (error) {
            alert('Error al obtener los ejemplares disponibles');
            return;
        }

        if (ejemplares.length === 0) {
            alert('Este libro no tiene ejemplares disponibles en este momento');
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
            const contenedor = crearElemento('div', 'form-check');
            const radio = crearElemento('input', 'form-check-input');
            radio.type = 'radio';
            radio.name = 'opcion_ejemplar';
            radio.id = `ejemplar_${ejemplar.id_ejemplar}`;
            radio.addEventListener('change', () => elegirEjemplar(ejemplar));

            const etiqueta = crearElemento('label', 'form-check-label');
            etiqueta.htmlFor = radio.id;
            etiqueta.append(crearElemento('code', '', ejemplar.codigo_ejemplar), ` — ${ejemplar.observacion ?? ''}`);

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
        if ($('elegir_ejemplar')) mostrar('elegir_ejemplar', false);
    }

    $('cambiar_libro').addEventListener('click', limpiarLibro);

    form.addEventListener('submit', (event) => {
        if (!$('id_socio').value || !$('id_ejemplar').value) {
            event.preventDefault();
            alert('Debe seleccionar un socio y un ejemplar');
        }
    });
}
