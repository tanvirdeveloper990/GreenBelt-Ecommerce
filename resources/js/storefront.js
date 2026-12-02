import "../css/storefront.css";
import { createApp, h } from "vue";
import { createInertiaApp, router } from "@inertiajs/vue3";
import Auth from "./Pages/Auth.vue";
import ErrorPage from "./Pages/Error.vue";
import { isStorefrontVisit } from "./Storefront/navigation";
import Category from "./Storefront/Category.vue";
import Checkout from "./Storefront/Checkout.vue";
import Contact from "./Storefront/Contact.vue";
import Home from "./Storefront/Home.vue";
import ProductDetails from "./Storefront/ProductDetails.vue";
import ProductCollection from "./Storefront/ProductCollection.vue";
import OrderSuccess from "./Storefront/OrderSuccess.vue";

import NewArrivals from './Storefront/NewArrivals.vue';
import Reviews from './Storefront/Reviews.vue';
import TrackOrder from './Storefront/TrackOrder.vue';
import Profile from './Pages/Profile.vue';
import CustomerOrders from './Pages/CustomerOrders.vue';
import CustomerOrderDetails from './Pages/CustomerOrderDetails.vue';
import CustomerPassword from './Pages/CustomerPassword.vue';
import HowToBuy from './Storefront/HowToBuy.vue';
const pages = {
    'Storefront/HowToBuy': HowToBuy,
    Profile,
    CustomerOrders,
    CustomerOrderDetails,
    CustomerPassword,
    'Storefront/TrackOrder': TrackOrder,
    'Storefront/NewArrivals': NewArrivals,
    'Storefront/Reviews': Reviews,
    "Storefront/Category": Category,
    "Storefront/Checkout": Checkout,
    "Storefront/Contact": Contact,
    "Storefront/Home": Home,
    "Storefront/ProductDetails": ProductDetails,
    "Storefront/ProductCollection": ProductCollection,
    "Storefront/OrderSuccess": OrderSuccess,
    Auth,
    Error: ErrorPage,
};

createInertiaApp({
    progress: { color: "#c36c8b", delay: 0, showSpinner: false },
    title: (title) => title,
    resolve: (name) => {
        const page = pages[name];
        if (!page) throw new Error(`Unknown storefront page: ${name}`);
        return page;
    },
    setup: ({ el, App, props, plugin }) =>
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el),
});

// Leave the storefront bundle only when a link goes to a different app or document.
router.on("before", (event) => {
    const visit = event.detail.visit;
    if (String(visit.method).toLowerCase() !== "get" || visit.prefetch) return;
    if (visit.only?.length || visit.except?.length) return;
    const url = new URL(visit.url, window.location.origin);
    if (isStorefrontVisit(url)) return;
    event.preventDefault();
    window.location.assign(url.href);
});
