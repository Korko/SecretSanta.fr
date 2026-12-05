import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ mode }) => ({
    plugins: [
        laravel({
            input: [
                'resources/css/kraft.css',
                'resources/js/common.js',
                'resources/js/dearSanta.js',
                'resources/js/fixOrganizer.js',
                'resources/js/kraftMenu.js',
                'resources/js/organizer.js',
                'resources/js/randomForm.js',
                // Shown by an <img> (errors/404), not by the CSS: Vite::asset() finds it in the manifest
                'resources/images/404-1.webp',
            ],
        }),
        vue(),
        // Only processes the CSS importing it: resources/css/kraft.css
        tailwindcss(),
    ],
}));
