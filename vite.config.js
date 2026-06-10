import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    envDir: 'workbench',
    server: {
        host: '127.0.0.1',
        port: 5173,
        strictPort: true,
        watch: {
            ignored: ['**/vendor/**', '**/node_modules/**', '**/.git/**'],
            followSymlinks: false,
        },
        hmr: {
            host: '127.0.0.1',
        },
    },
    plugins: [
        tailwindcss(),
        laravel({
            input: ['resources/css/app.css', 'resources/js/echo.js'],
            // Output into the testbench skeleton's public dir so the workbench
            // browser can load compiled assets during local development.
            // This folder lives in vendor and is gitignored — consumers get
            // the raw resources/js/echo.js published to their own app.
            publicDirectory: 'vendor/orchestra/testbench-core/laravel/public',
            refresh: [
                'resources/views/**',
                'resources/css/**',
                'workbench/resources/views/**',
                'workbench/routes/**',
                'src/**',
            ],
        }),
    ],
});

