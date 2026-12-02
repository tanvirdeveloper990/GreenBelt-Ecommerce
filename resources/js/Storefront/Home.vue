<script setup>
import {
    computed,
    ref,
    provide,
    watch,
    onMounted,
    onBeforeUnmount,
    nextTick,
} from "vue";
import { Head, usePage, router } from "@inertiajs/vue3";
import { Grid2X2, Headphones, Package, ShieldCheck, ShoppingCart, Truck } from "@lucide/vue";
import Swal from "sweetalert2";
import { notify } from "./notify";
import { trackCartChange } from "./tracking";
import PolicyContent from "./Components/PolicyContent.vue";
import MissionVisionContent from "./Components/MissionVisionContent.vue";
import StorefrontLayout from "./StorefrontLayout.vue";
import HomeProductCard from "./Components/HomeProductCard.vue";
import CollectionShowcase from "./Components/CollectionShowcase.vue";
import CategoryCarousel from "./Components/CategoryCarousel.vue";
import StoreMarquee from "./Components/StoreMarquee.vue";

import { readWishlist, saveWishlist, wishlistUrl } from "./wishlist";
import { playCartSound, readCart, saveCart } from './storefrontContext';
const props = defineProps({
    searchTerm: { type: String, default: '' },
    products: { type: Array, default: () => [] },
    searchProducts: { type: Array, default: () => [] },
    newArrivals: { type: Array, default: () => [] },
    categorySections: { type: Array, default: () => [] },
    popularCategories: { type: Array, default: () => [] },
    policy: Object,
    missionBlocks: Array,
    banners: { type: Array, default: () => [] },
    settings: { type: Object, default: () => ({}) },
    wishlistMode: { type: Boolean, default: false },

});
const page = usePage();
watch(() => [props.searchTerm, props.wishlistMode], ([value, mode]) => {
    query.value = value;
    search.value = mode ? '' : value;
    wishOnly.value = mode;
    wishlist.value = readWishlist();
    nextTick(reconcileWishlist);
});
const panel = ref(null),
    selected = ref(null),
    query = ref(props.searchTerm),
    search = ref(props.wishlistMode ? '' : props.searchTerm),
    wishlist = ref(readWishlist()),
    wishOnly = ref(props.wishlistMode),
    cart = ref(readCart()),
    selectedVariantId = ref(null),

    qty = ref(1),
    scrolled = ref(false),
    searchFocused = ref(false);
const slide = ref(0);
const activeBanner = computed(() => props.banners[slide.value] ?? props.banners[0]);
watch(cart, saveCart, { deep: true });
let slideTimer;
let touchStart = 0;
let previousFocus;
const taka = (n) => "৳" + n.toLocaleString("en-IN");
// Featured Picks shows two rows (10 products) until "View all" is pressed.
const categoryUrl = (category) => `/categories/${encodeURIComponent(category.slug || category.id)}`;
const cartCount = computed(() =>
    cart.value.reduce((sum, item) => sum + item.qty, 0),
);
const selectedVariant = computed(
    () =>
        selected.value?.variants?.find(
            (option) => option.id === selectedVariantId.value,
        ) || null,
);
const subtotal = computed(() =>
    cart.value.reduce((sum, item) => sum + item.qty * item.price, 0),
);
const visibleProducts = computed(() =>
    props.products.filter(
        (p) =>
            (!wishOnly.value || wishlist.value.includes(p.id)) &&
            (!search.value ||
                (p.name + " " + p.category)
                    .toLowerCase()
                    .includes(search.value.toLowerCase())),
    ),
);
const searchSuggestions = computed(() => {
    const term = query.value.trim().toLowerCase();
    if (!term) return [];

    return props.searchProducts
        .filter((product) =>
            `${product.name} ${product.category}`.toLowerCase().includes(term),
        )
        .slice(0, 7);
});

function openPanel(name) {
    previousFocus = document.activeElement;
    panel.value = name;
    nextTick(() =>
        document.querySelector("#" + name + "Sidebar button")?.focus(),
    );
}
function closePanel() {
    panel.value = null;
    previousFocus?.focus();
}
function submitSearch() {
    if (props.policy) {
        router.get('/', { q: query.value.trim() }, { preserveScroll: false });
        return;
    }
    search.value = query.value.trim();
    searchFocused.value = Boolean(search.value);
    wishOnly.value = false;
    document
        .getElementById("collections")
        ?.scrollIntoView({ behavior: "smooth" });
}
function closeSearchSuggestions() {
    searchFocused.value = false;
}
function showWishlist() {
    closePanel();
    router.visit(wishlistUrl(wishlist.value));
}
function reconcileWishlist() {
    if (!props.wishlistMode) return;
    const saved = readWishlist();
    const requested = (new URL(page.url, window.location.origin).searchParams.get('wish_ids') || '')
        .split(',').filter(Boolean).map(Number);
    if (saved.join(',') !== requested.join(',')) {
        router.visit(wishlistUrl(saved), { replace: true });
        return;
    }
    const available = new Set(props.products.map(product => product.id));
    wishlist.value = saved.filter(id => available.has(id));
    saveWishlist(wishlist.value);
}
function toggleWish(id) {
    wishlist.value = wishlist.value.includes(id)
        ? wishlist.value.filter((v) => v !== id)
        : [...wishlist.value, id];
    saveWishlist(wishlist.value);
}
function showAllProducts() {
    if (wishOnly.value) {
        router.visit('/#collections');
        return;
    }
    search.value = '';
    query.value = '';
}
function openQuickView(product) {
    previousFocus = document.activeElement;
    selected.value = product;
    selectedVariantId.value = null;
    qty.value = 1;
    nextTick(() => document.getElementById("qvClose")?.focus());
}
function closeQuickView() {
    selected.value = null;
    previousFocus?.focus();
}
function addToCart() {
    const variant = selected.value.variants?.find(
        (option) => option.id === selectedVariantId.value,
    );
    if (selected.value.variants?.length && !variant) {
        notify("Choose a product option before adding it to your cart.");
        return;
    }
    const key = selected.value.id + "-" + (variant?.id || "default");
    const item = cart.value.find((p) => p.key === key);
    if (
        (variant?.stock ?? selected.value.stock) <
        qty.value + (item?.qty || 0)
    ) {
        notify("The selected quantity is not available.");
        return;
    }
    if (item) item.qty += qty.value;
    else
        cart.value.push({
            ...selected.value,
            key,
            variant_id: variant?.id || null,
            stock: variant?.stock ?? selected.value.stock,
            variant_label: variant?.label || "",
            price: variant?.price ?? selected.value.price,
            qty: qty.value,
        });
    void playCartSound();
    trackCartChange('add_to_cart', { ...selected.value, price: variant?.price ?? selected.value.price, variant_label: variant?.label }, qty.value);
    notify(`${qty.value} × ${selected.value.name} added to cart.`);
}
async function removeItem(item) {
    const result = await Swal.fire({
        title: "Remove this item?",
        text: item.name,
        icon: "warning",
        showCancelButton: true,
        showCloseButton: true,
        allowOutsideClick: false,
        allowEscapeKey: false,
        confirmButtonText: "Yes, remove",
        cancelButtonText: "No, keep it",
        confirmButtonColor: "#123b2b",
    });
    if (result.isConfirmed) {
        trackCartChange('remove_from_cart', item, item.qty);
        cart.value = cart.value.filter((p) => p.key !== item.key);
    }
}
function trap(event, root) {
    if (event.key !== "Tab") return;
    const controls = [
        ...root.querySelectorAll("button,a[href],input,select"),
    ].filter((el) => el.getClientRects().length);
    const first = controls[0],
        last = controls.at(-1);
    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last?.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first?.focus();
    }
}
function trapQuickView(event) {
    trap(event, event.currentTarget);
}
function trapPanel(event) {
    if (panel.value)
        trap(event, document.getElementById(panel.value + "Sidebar"));
}
watch([panel, selected], () => {
    document.body.classList.toggle(
        "overflow-hidden",
        !!panel.value || !!selected.value,
    );
});
function changeSlide(direction) {
    const count = props.banners.length;
    slide.value = count ? (slide.value + direction + count) % count : 0;
}
function pauseSlides() {
    clearInterval(slideTimer);
}
function startSlides() {
    pauseSlides();
    if (
        props.banners.length > 1 &&
        !window.matchMedia("(prefers-reduced-motion: reduce)").matches
    )
        slideTimer = setInterval(() => changeSlide(1), 5000);
}
function swipe(event) {
    const diff = event.changedTouches[0].clientX - touchStart;
    if (Math.abs(diff) > 50) changeSlide(diff < 0 ? 1 : -1);
    startSlides();
}
function updateScroll() {
    scrolled.value = window.scrollY > 40;
}
onMounted(() => {
    reconcileWishlist();
    startSlides();
    updateScroll();
    window.addEventListener("scroll", updateScroll, { passive: true });
    document.addEventListener("keydown", trapPanel);
    if (wishOnly.value || search.value) nextTick(() => document.getElementById("collections")?.scrollIntoView());
});
onBeforeUnmount(() => {
    pauseSlides();
    window.removeEventListener("scroll", updateScroll);
    document.removeEventListener("keydown", trapPanel);
    document.body.classList.remove("overflow-hidden");
});
provide("storefront", {
    panel,
    openPanel,
    closePanel,
    query,
    submitSearch,
    searchSuggestions,
    searchFocused,
    closeSearchSuggestions,
    showWishlist,
    wishlist,
    cart,
    cartCount,
    subtotal,
    taka,
    removeItem,
    notify,
    scrolled,
    toggleWish,
    openQuickView,
    deliveryCharges: {
        insideDhaka: Number(props.settings.shipping_inside_dhaka ?? 80),
        outsideDhaka: Number(props.settings.shipping_outside_dhaka ?? 150),
    },
});
</script>
<template>
    <Head
        :title="
            policy
                ? policy.title + ' | ' + settings.company_name
                : settings.company_name
        "
        /><StorefrontLayout>
        <MissionVisionContent v-if="missionBlocks" :blocks="missionBlocks" />
        <PolicyContent v-else-if="policy" :policy="policy" />
        <template v-else>
            <section v-if="!wishOnly && !search && banners.length" class="mx-auto max-w-7xl sm:px-4 sm:pt-6">
                <div class="overflow-hidden sm:rounded-xl">
                    <div
                        class="relative w-full overflow-hidden bg-[#F8F8FA]"
                        id="bannerSlider"
                        v-if="banners.length"
                        @mouseenter="pauseSlides"
                        @mouseleave="startSlides"
                        @touchstart.passive="
                            touchStart = $event.touches[0].clientX;
                            pauseSlides();
                        "
                        @touchend="swipe($event)"
                        @touchcancel="startSlides"
                        @focusin="pauseSlides"
                        @focusout="startSlides"
                        aria-roledescription="carousel"
                    >
                        <Transition name="hero-slide" mode="out-in">
                            <a v-if="activeBanner" :key="activeBanner.id" href="#collections" class="relative block w-full"
                                :class="{ 'store-leather-hero-link': activeBanner.image === '/assets/chowdhury-leather/banner.webp' }">
                                <img
                                    :src="activeBanner.image"
                                    :alt="activeBanner.image === '/assets/chowdhury-leather/banner.webp' ? '' : (settings.company_name || 'Store') + ' banner ' + (slide + 1)"
                                    class="block h-auto w-full"
                                    fetchpriority="high"
                                />
                                <div v-if="activeBanner.image === '/assets/chowdhury-leather/banner.webp'" class="store-leather-hero">
                                    <h1>Carry Your Style. Every Day.</h1>
                                    <p>Explore premium bags, wallets and handbags designed for everyday elegance.</p>
                                    <span>Shop Collection <span aria-hidden="true">→</span></span>
                                </div>
                                <div v-if="settings.preview_showcase && slide === 0" class="store-preview-hero">
                                    <h1>Everyday beauty, <span>made simple</span></h1>
                                    <p>Explore skincare, makeup and more.</p>
                                    <ul class="store-preview-benefits">
                                        <li><Truck />Quick delivery</li>
                                        <li><ShieldCheck />Beauty essentials</li>
                                        <li><Package />Cash on delivery</li>
                                        <li><Headphones />Support</li>
                                    </ul>
                                    <span class="store-preview-cta"><ShoppingCart /> Shop now</span>
                                </div>
                            </a>
                        </Transition>
                        <template v-if="banners.length > 1">
                            <button
                                v-for="direction in [-1, 1]"
                                :key="direction"
                                type="button"
                                data-no-spinner
                                @click="changeSlide(direction)"
                                :aria-label="direction < 0 ? 'Previous slide' : 'Next slide'"
                                class="absolute top-1/2 grid h-7 w-7 -translate-y-1/2 place-items-center rounded-full bg-white/80 text-slate-700 shadow transition hover:bg-white sm:h-10 sm:w-10"
                                :class="direction < 0 ? 'left-2 sm:left-4' : 'right-2 sm:right-4'"
                            >
                                <svg class="h-3.5 w-3.5 sm:h-5 sm:w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" :d="direction < 0 ? 'M15 19l-7-7 7-7' : 'M9 5l7 7-7 7'" /></svg>
                            </button>
                        </template>
                    </div>
                    <StoreMarquee :message="settings.marquee" />
                </div>
                    <div v-if="banners.length > 1" id="sliderDots" class="hero-dots" aria-label="Choose a banner">
                        <button v-for="n in banners.length" :key="n" type="button" data-no-spinner
                            @click="slide = n - 1; startSlides()"
                            :aria-label="'Go to slide ' + n"
                            :aria-current="slide === n - 1 ? 'true' : undefined"></button>
                    </div>
            </section>
            <CategoryCarousel v-if="!wishOnly && !search && popularCategories.length" :categories="popularCategories" />
            <div id="collections" class="scroll-mt-52 pb-14">
                <CollectionShowcase v-if="!search && !wishOnly" title="New Arrivals" :products="newArrivals"
                    href="/products?collection=new" link-label="View All" :link-icon="Grid2X2" />
                <div
                    v-if="search || wishOnly"
                    class="mx-auto max-w-7xl px-4 pt-6 sm:pt-8"
                >
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-stone bg-gradient-to-r from-blush to-white px-4 py-3.5 sm:px-5 sm:py-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-brand-dark shadow-sm ring-1 ring-stone">
                                <svg v-if="wishOnly" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.6s-8.1-4.8-8.1-10.8A4.6 4.6 0 0 1 12 7a4.6 4.6 0 0 1 8.1 2.8c0 6-8.1 10.8-8.1 10.8Z" /></svg>
                                <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path stroke-linecap="round" d="m20 20-3.5-3.5" /></svg>
                            </span>
                            <div class="min-w-0">
                                <h2 class="truncate text-base font-semibold text-slate-900 sm:text-lg">
                                    {{ wishOnly ? "My wishlist" : "Results for “" + search + "”" }}
                                </h2>
                                <p class="text-xs text-slate-500">
                                    {{ visibleProducts.length }} {{ visibleProducts.length === 1 ? "item" : "items" }}
                                    {{ wishOnly ? "saved" : "found" }}
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="showAllProducts"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-dark sm:px-5 sm:text-sm"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6.5" height="6.5" rx="1.5" /><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5" /><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5" /><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5" /></svg>
                            Show all products
                        </button>
                    </div>
                </div>
                <div
                    v-if="(search || wishOnly) && !visibleProducts.length"
                    class="mx-auto max-w-7xl px-4 pt-5"
                >
                    <div class="flex flex-col items-center rounded-2xl border border-dashed border-slate-200 bg-white px-6 py-14 text-center">
                        <span class="grid h-16 w-16 place-items-center rounded-full bg-blush text-brand-dark">
                            <svg v-if="wishOnly" class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linejoin="round" d="M12 20.6s-8.1-4.8-8.1-10.8A4.6 4.6 0 0 1 12 7a4.6 4.6 0 0 1 8.1 2.8c0 6-8.1 10.8-8.1 10.8Z" /></svg>
                            <svg v-else class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path stroke-linecap="round" d="m20 20-3.5-3.5" /></svg>
                        </span>
                        <h3 class="mt-4 text-base font-semibold text-slate-900">
                            {{ wishOnly ? "Your wishlist is empty" : "No matching products" }}
                        </h3>
                        <p class="mt-1 max-w-xs text-sm text-slate-500">
                            {{
                                wishOnly
                                    ? "Tap the heart icon on any product to save it here."
                                    : "Try another word, or browse all products."
                            }}
                        </p>
                        <button
                            type="button"
                            @click="showAllProducts"
                            class="mt-5 inline-flex items-center gap-2 rounded-full border border-brand px-5 py-2.5 text-sm font-semibold text-brand-dark transition hover:bg-blush"
                        >
                            Browse products
                        </button>
                    </div>
                </div>
                <div
                    v-if="(search || wishOnly) && visibleProducts.length"
                    class="mx-auto grid max-w-7xl grid-cols-2 gap-2 px-2 pt-5 sm:gap-4 sm:px-4 md:grid-cols-3 lg:grid-cols-4"
                >
                    <HomeProductCard
                        v-for="product in visibleProducts"
                        :key="product.id"
                        :product="product"
                    />
                </div>
                <template v-if="!search && !wishOnly">
                    <CollectionShowcase
                        v-for="category in categorySections"
                        :key="category.id"
                        :title="category.name"
                        :products="category.products"
                        :href="categoryUrl(category)"
                    />
                </template>
            </div>

            <div
                v-if="selected"
                id="qvModal"
                class="fixed inset-0 z-[70] flex items-end justify-center transition-opacity duration-300 sm:items-center sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="qvName"
                @keydown="trapQuickView"
            >
                <div id="qvBackdrop" class="absolute inset-0 bg-black/60"></div>

                <div
                    id="qvBox"
                    class="relative grid max-h-[92vh] w-full max-w-4xl overflow-y-auto bg-white transition-transform duration-300 md:grid-cols-2"
                >
                    <button
                        id="qvClose"
                        @click="closeQuickView"
                        aria-label="Close quick view"
                        class="absolute right-3 top-3 z-10 flex h-9 w-9 items-center justify-center rounded-full bg-white text-black shadow hover:bg-black hover:text-white"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                d="M6 6l12 12M18 6L6 18"
                            />
                        </svg>
                    </button>

                    <div
                        class="aspect-[3/4] bg-neutral-100 md:aspect-auto md:h-full"
                    >
                        <img
                            v-if="selected.image"
                            id="qvImg"
                            :src="selected.image"
                            :alt="selected.name"
                            class="h-full w-full object-cover object-top"
                        />
                        <div
                            v-else
                            class="grid h-full min-h-64 place-items-center text-sm text-neutral-500"
                        >
                            Product image coming soon
                        </div>
                    </div>

                    <div class="flex flex-col p-6 sm:p-8">
                        <p
                            id="qvCat"
                            class="text-[11px] font-medium tracking-[0.25em] text-neutral-500"
                        >
                            {{ selected.category }}
                        </p>
                        <h3
                            id="qvName"
                            class="mt-2 text-xl font-semibold uppercase tracking-[0.06em] text-black sm:text-2xl"
                        >
                            {{ selected.name }}
                        </h3>
                        <div class="mt-3 flex items-center gap-3">
                            <span
                                id="qvPrice"
                                class="text-xl font-bold text-black"
                                >{{
                                    taka(
                                        selectedVariant?.price ??
                                            selected.price,
                                    )
                                }}</span
                            >
                            <span
                                id="qvOld"
                                class="text-sm text-neutral-400 line-through"
                                >{{
                                    selected.oldPrice && !selectedVariant
                                        ? taka(selected.oldPrice)
                                        : ""
                                }}</span
                            >
                        </div>
                        <p
                            v-if="selected.description"
                            class="mt-5 text-sm leading-relaxed text-neutral-600"
                        >
                            {{ selected.description }}
                        </p>

                        <p
                            v-if="selected.variants?.length"
                            class="mt-6 text-[11px] font-semibold tracking-[0.2em] text-black"
                        >
                            SELECT OPTION
                        </p>
                        <div id="qvSizes" class="mt-3 flex flex-wrap gap-2">
                            <button
                                v-for="option in selected.variants"
                                :key="option.id"
                                @click="selectedVariantId = option.id"
                                :aria-pressed="selectedVariantId === option.id"
                                class="h-10 min-w-[44px] border px-3 text-xs font-semibold"
                                :class="
                                    selectedVariantId === option.id
                                        ? 'border-black bg-black text-white'
                                        : 'border-black/20 text-black'
                                "
                                :disabled="option.stock < 1"
                            >
                                {{ option.label || "Option " + option.id }}
                            </button>
                            <span
                                v-if="!selected.variants?.length"
                                class="text-sm text-neutral-600"
                                >Standard</span
                            >
                        </div>

                        <div class="mt-6 flex items-center gap-3">
                            <div
                                class="flex items-center border border-black/20"
                            >
                                <button
                                    id="qvMinus"
                                    @click="qty = Math.max(1, qty - 1)"
                                    class="h-12 w-10 text-lg hover:bg-neutral-100"
                                    aria-label="Decrease"
                                >
                                    −
                                </button>
                                <span
                                    id="qvQty"
                                    class="w-8 text-center text-sm font-medium"
                                    >{{ qty }}</span
                                >
                                <button
                                    id="qvPlus"
                                    @click="qty++"
                                    class="h-12 w-10 text-lg hover:bg-neutral-100"
                                    aria-label="Increase"
                                >
                                    +
                                </button>
                            </div>
                            <button
                                id="qvAdd"
                                @click="addToCart"
                                class="h-12 flex-1 bg-olive-dark text-xs font-semibold uppercase tracking-[0.2em] text-white transition hover:bg-maroon"
                            >
                                Add to cart
                            </button>
                        </div>
                        <p
                            id="qvMsg"
                            class="mt-3 h-4 text-xs text-neutral-600"
                        ></p>
                    </div>
                </div>
            </div>
        </template>
    </StorefrontLayout>
</template>
