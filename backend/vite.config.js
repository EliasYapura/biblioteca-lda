import { readdirSync } from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Cada página que obtiene sus datos de la API tiene su script en resources/js/paginas/ y
// lo incluye con @vite. Se compilan todos, para no tener que anotar cada uno acá.
const paginas = readdirSync('resources/js/paginas', { recursive: true })
    .filter((archivo) => archivo.endsWith('.js'))
    .map((archivo) => `resources/js/paginas/${archivo.replaceAll('\\', '/')}`);

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/circulacion.js',
                ...paginas,
            ],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
