import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Font toko (Lexend) di-bundle dari @fontsource lewat app.css, jadi build tidak mengambil apa pun dari internet.
export default defineConfig({
    plugins: [
        laravel({
            // alpine.js hanya dimuat halaman toko TANPA komponen Livewire (komponen Livewire membawa Alpine sendiri)
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/alpine.js'],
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
