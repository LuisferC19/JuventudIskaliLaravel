import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/publico.css',
                'resources/css/app.css',
                'resources/css/ModulosAdmi.css',
                'resources/css/iskali-ui.css',
                'resources/css/auth.css',
                'resources/css/Landing_Styles.css',
                'resources/css/landing.css',
                'resources/js/app.js',
                'resources/js/ModuleShell.js',
                'resources/js/AppSistema.js',
                'resources/js/Validaciones.js',
                'resources/js/dashboard.js',
                'resources/js/panel.js',
                'resources/js/landing.js',
                'resources/js/auth.js',
                'resources/js/publico-login.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
