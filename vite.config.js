import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/echo.js'],
            // Output into the testbench skeleton's public dir so the workbench
            // browser can load compiled assets during local development.
            // This folder lives in vendor and is gitignored — consumers get
            // the raw resources/js/echo.js published to their own app.
            publicDirectory: 'vendor/orchestra/testbench-core/laravel/public',
            refresh: true,
        }),
    ],
});

