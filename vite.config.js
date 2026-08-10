import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// No webfont is bundled on purpose: the public copy is Bulgarian (Cyrillic),
// and the default Laravel webfont has no Cyrillic coverage. The system font
// stack in resources/css/app.css renders Cyrillic correctly everywhere and
// costs zero network requests, which matters on shared hosting.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
