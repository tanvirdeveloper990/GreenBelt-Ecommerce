import "../css/app.css";
import { createApp, h } from "vue";
import { createInertiaApp, router, usePage } from "@inertiajs/vue3";
import Swal from "sweetalert2";
const toast = (icon, title) =>
    Swal.fire({
        toast: true,
        position: "top-end",
        icon,
        title,
        showConfirmButton: false,
        timer: 4000,
        timerProgressBar: true,
    });
router.on("success", (event) => {
    const f = event.detail.page.props.flash;
    if (f?.success) toast("success", f.success);
    if (f?.error) toast("error", f.error);
});
router.on("error", () =>
    toast("error", "Please check the highlighted fields."),
);
// Storefront uses a separate stylesheet and root document from the account UI.
router.on("before", (event) => {
    if (event.detail.visit.url.pathname === "/") {
        window.location.assign(event.detail.visit.url.href);
        return false;
    }
});
const page = usePage();
createInertiaApp({
    title: (title) => {
        const props = page.props;
        const siteName = props?.adminBrand?.company_name?.trim()
            || props?.branding?.company_name?.trim()
            || props?.storeSettings?.company_name?.trim()
            || "Store";
        return title ? `${title} · ${siteName}` : siteName;
    },
    resolve: (name) => {
        // The landing page builder is large, so it loads as its own chunk only when opened.
        if (name === "LandingPageEditor") return import("./Pages/LandingPageEditor.vue");
        const pages = import.meta.glob(["./Pages/*.vue", "!./Pages/LandingPageEditor.vue"], { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup: ({ el, App, props, plugin }) =>
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el),
    progress: { color: "#16745b" },
});
