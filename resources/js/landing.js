// Public landing pages: a small bundle with the renderer only (no editor code).
import "./LandingBuilder/landing.css";
import "./Storefront/toast.css";
import { createApp, h } from "vue";
import { createInertiaApp } from "@inertiajs/vue3";
import LandingPage from "./Landing/LandingPage.vue";

createInertiaApp({
    progress: false,
    title: (title) => title,
    resolve: (name) => {
        if (name !== "LandingPage") throw new Error(`Unknown page: ${name}`);
        return LandingPage;
    },
    setup: ({ el, App, props, plugin }) => createApp({ render: () => h(App, props) }).use(plugin).mount(el),
});
