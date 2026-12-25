import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/super-admin-module.js',
                'resources/js/edunexa.js',
                'resources/js/academic.js',
                'resources/js/attendance.js',
                'resources/js/finance.js',
                'resources/js/student.js',
                'resources/js/admission.js',
                'resources/js/examination.js',
                'resources/js/operations.js',
                'resources/js/dashboard.js',
                'resources/js/schools.js',
                'resources/js/timetable.js',
                'resources/js/role-dashboard.js',
                'resources/js/marketplace.js',
                'resources/js/vendor.js',
                'resources/js/import-center.js',
                'resources/js/super-admin-scripts.js',
                'resources/js/tabs.js',
                'resources/js/user-menu.js',
                'resources/js/auth.js',
                'resources/css/home.css',
                'resources/js/home.js',
                'resources/css/site.css',
                'resources/js/site.js',
                'resources/css/auth.css',
                'resources/css/dashboard.css',
                'resources/css/academic.css',
                'resources/css/attendance.css',
                'resources/css/admission.css',
                'resources/css/finance.css',
                'resources/css/examination.css',
                'resources/css/timetable.css',
                'resources/css/student.css',
                'resources/css/operations.css',
                'resources/css/marketplace.css',
                'resources/css/vendor.css',
                'resources/css/import-center.css',
                'resources/css/documents.css',
                'resources/css/public-school.css',
                'resources/css/public.css',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        // Production minification uses Vite's built-in (Rolldown) minifier;
        // sourcemaps stay off so no debug payload ships to clients. No
        // explicit `target`: forcing es2020 makes LightningCSS duplicate
        // :is() rules as :-webkit-any() fallbacks, doubling those files.
        sourcemap: false,
        reportCompressedSize: false,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
