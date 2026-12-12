import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Public site + portal: Bootstrap 5 (Sass) + vanilla JS modules.
// The admin panel (Filament) ships its own compiled assets and is not built here.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/scss/app.scss', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    css: {
        preprocessorOptions: {
            scss: {
                // Bootstrap 5.3 still uses @import / global functions internally.
                silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'mixed-decls', 'if-function'],
                quietDeps: true,
            },
        },
    },
    build: {
        chunkSizeWarningLimit: 700,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
