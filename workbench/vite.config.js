import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    build: {
        emptyOutDir: true,
    },
    resolve: {
        // The package's react.js lives outside this folder, where no node_modules is found.
        dedupe: ['react', 'react-dom'],
    },
    plugins: [
        tailwindcss(),
        laravel({
            input: ['resources/js/app.js', 'resources/js/playground.jsx'],
            // Testbench-Dusk boots the Workbench from its Laravel skeleton.
            // Keep the Vite manifest in that application's public directory so
            // @vite() resolves exactly as it does in a normal Laravel app.
            publicDirectory: '../vendor/orchestra/testbench-dusk/laravel/public',
            refresh: true,
        }),
    ],
});
