import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/account.css', 'resources/css/app.css', 'resources/css/immersive.css', 'resources/css/roster.css', 'resources/css/member-home.css', 'resources/css/account-pages.css', 'resources/css/mixer.css', 'resources/js/app.js', 'resources/css/filament/admin-skin.css', 'resources/css/filament/admin-home.css', 'resources/js/admin-motion.js'],
            refresh: ['resources/views/**', 'lang/**', 'routes/**', 'app/**', 'config/**'],
        }),
    ],
});
