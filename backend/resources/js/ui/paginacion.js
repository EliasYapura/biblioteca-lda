/**
 * Paginación de los listados con el `meta` de un paginado de la API, con el mismo aspecto
 * que los enlaces de Laravel. Cada página es un enlace a la misma dirección con otro
 * `page`: se conservan la búsqueda y los filtros, y el botón de volver del navegador
 * funciona como antes.
 */

/** Páginas que se muestran a cada lado de la actual. */
const VECINAS = 2;

/**
 * @param {HTMLElement} contenedor
 * @param {{current_page: number, last_page: number, total: number, from: ?number, to: ?number}} meta
 */
export function paginar(contenedor, meta) {
    contenedor.replaceChildren();
    if (meta.last_page <= 1) {
        return;
    }

    const lista = document.createElement('ul');
    lista.className = 'pagination mb-0';

    const actual = meta.current_page;
    lista.append(item('«', actual - 1, { deshabilitado: actual === 1, etiqueta: 'Anterior' }));

    paginasVisibles(actual, meta.last_page).forEach((pagina) => {
        lista.append(pagina === null ? item('…', null, { deshabilitado: true }) : item(String(pagina), pagina, { activo: pagina === actual }));
    });

    lista.append(item('»', actual + 1, { deshabilitado: actual === meta.last_page, etiqueta: 'Siguiente' }));

    const resumen = document.createElement('p');
    resumen.className = 'small text-muted mb-0';
    resumen.textContent = `Mostrando ${meta.from} a ${meta.to} de ${meta.total} resultados`;

    const nav = document.createElement('nav');
    nav.className = 'd-flex justify-content-between align-items-center flex-wrap gap-2 mt-3';
    nav.setAttribute('aria-label', 'Paginación');
    nav.append(resumen, lista);
    contenedor.append(nav);
}

/**
 * La página pedida en la dirección actual (?page=), o 1.
 */
export function paginaActual() {
    const pagina = Number.parseInt(new URLSearchParams(window.location.search).get('page'), 10);
    return Number.isInteger(pagina) && pagina > 0 ? pagina : 1;
}

function paginasVisibles(actual, ultima) {
    const paginas = [];
    for (let pagina = 1; pagina <= ultima; pagina++) {
        const cerca = Math.abs(pagina - actual) <= VECINAS;
        if (pagina === 1 || pagina === ultima || cerca) {
            paginas.push(pagina);
        } else if (paginas.at(-1) !== null) {
            paginas.push(null);
        }
    }
    return paginas;
}

function item(texto, pagina, { activo = false, deshabilitado = false, etiqueta } = {}) {
    const li = document.createElement('li');
    li.className = `page-item${activo ? ' active' : ''}${deshabilitado ? ' disabled' : ''}`;

    const enlace = document.createElement(deshabilitado || activo ? 'span' : 'a');
    enlace.className = 'page-link';
    enlace.textContent = texto;
    if (etiqueta) {
        enlace.setAttribute('aria-label', etiqueta);
    }
    if (enlace instanceof HTMLAnchorElement) {
        const url = new URL(window.location.href);
        url.searchParams.set('page', pagina);
        enlace.href = url.pathname + url.search;
    }

    li.append(enlace);
    return li;
}
