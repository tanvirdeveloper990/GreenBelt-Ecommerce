import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";
import tailwindcss from "@tailwindcss/vite";
export default defineConfig({
    plugins: [
        laravel({
            input: ["resources/js/app.js", "resources/js/storefront.js", "resources/js/landing.js"],
            refresh: true,
        }),
        vue({ template: { transformAssetUrls: { includeAbsolute: false } } }),
        tailwindcss(),
    ],
});

