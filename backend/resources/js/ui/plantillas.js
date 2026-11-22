/**
 * Relleno de las páginas con los datos de la API.
 *
 * El HTML sigue en Blade: cada página marca dónde va cada dato y JavaScript sólo pone los
 * valores, siempre con textContent. Así el diseño no se escribe dos veces y ningún dato
 * del usuario se interpreta como HTML.
 *
 *   <span data-campo="socio.apellido"></span>          → texto del dato
 *   <a data-href="/prestamos/{id_prestamo}">           → atributo href con datos
 *   <template id="fila-prestamo">…</template>          → una copia por elemento de una lista
 */

/**
 * Valor de un camino con puntos, p. ej. valor(prestamo, 'ejemplar.libro.titulo').
 */
export function valor(datos, camino) {
    return camino.split('.').reduce((actual, clave) => actual?.[clave], datos);
}

/**
 * Pone los datos en los elementos marcados dentro de `raiz`.
 *
 * @param {ParentNode} raiz
 * @param {object} datos
 * @param {Record<string, (datos: object) => string>} [calculados]  Valores que no salen
 *        directo de la respuesta, p. ej. { socio: (p) => `${p.socio.apellido}, …` }.
 */
export function rellenar(raiz, datos, calculados = {}) {
    raiz.querySelectorAll('[data-campo]').forEach((el) => {
        const campo = el.dataset.campo;
        const contenido = campo in calculados ? calculados[campo](datos) : valor(datos, campo);
        el.textContent = contenido ?? '';
    });

    raiz.querySelectorAll('[data-href]').forEach((el) => {
        el.href = el.dataset.href.replace(/\{([\w.]+)\}/g, (_, camino) => encodeURIComponent(valor(datos, camino) ?? ''));
    });

    return raiz;
}

/**
 * Una copia de la plantilla por cada elemento, rellena, dentro del contenedor.
 *
 * @param {HTMLElement} contenedor
 * @param {HTMLTemplateElement} plantilla
 * @param {object[]} elementos
 * @param {Record<string, (datos: object) => string>} [calculados]
 */
export function listar(contenedor, plantilla, elementos, calculados = {}) {
    contenedor.replaceChildren(...elementos.map((datos) => rellenar(plantilla.content.cloneNode(true), datos, calculados)));
}

/**
 * Muestra u oculta los elementos marcados con data-estado="cargando|vacio|datos" dentro de
 * `raiz`, según el estado actual.
 *
 * @param {ParentNode} raiz
 * @param {'cargando'|'vacio'|'datos'|'error'} estado
 */
export function mostrarEstado(raiz, estado) {
    raiz.querySelectorAll('[data-estado]').forEach((el) => {
        el.classList.toggle('d-none', el.dataset.estado !== estado);
    });
}
