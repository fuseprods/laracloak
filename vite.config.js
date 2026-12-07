import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/interface.css',
                'resources/css/panel/page-builder.css',
                'resources/js/interface.js',
                'resources/js/panel/page-builder.js',
                'resources/js/panel/page-editor.js',
                'resources/js/panel/tom-select.js',
                'resources/js/front.js',
            ],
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
