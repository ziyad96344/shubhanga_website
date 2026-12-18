import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/account.css', 'resources/js/app.js', 'resources/css/admin.css', 'resources/js/admin.js', 'resources/css/cbse.css', 'resources/js/cbse.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Serif', {
                    weights: [400],
                    styles: ['normal', 'italic'],
                }),
                bunny('Outfit', {
                    weights: [300, 400, 500, 600, 700],
                }),
                bunny('Pinyon Script', {
                    weights: [400],
                }),
                bunny('Kalam', {
                    weights: [400, 700],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
