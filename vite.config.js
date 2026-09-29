import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

let vuePlugin = null;
try {
    const vueModule = await import('@vitejs/plugin-vue');
    vuePlugin = vueModule.default ? vueModule.default({
        template: {
            transformAssetUrls: {
                base: null,
                includeAbsolute: false,
            },
        },
    }) : vueModule({
        template: {
            transformAssetUrls: {
                base: null,
                includeAbsolute: false,
            },
        },
    });
} catch {
    console.warn('⚠ @vitejs/plugin-vue not found in node_modules yet. Run "npm i" to install it.');
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
        ...(vuePlugin ? [vuePlugin] : []),
    ],
    resolve: {
        alias: {
            'vue': 'vue/dist/vue.esm-bundler.js',
            '@': '/resources/js',
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
