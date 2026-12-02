<script setup>
import { inject, computed, onMounted, onUnmounted, ref, watch } from "vue";
import { Link, usePage, router } from "@inertiajs/vue3";
import { BadgeCheck, Flame, Headphones, House, Info, Menu, PackageSearch, Search, ShoppingCart, Tag, Trash2, UserRound } from "@lucide/vue";
import StoreNavigation from "./StoreNavigation.vue";
const {
    panel,
    openPanel,
    closePanel,
    query,
    submitSearch,
    searchSuggestions,
    searchFocused,
    closeSearchSuggestions,
    cart,
    cartCount,
    subtotal,
    taka,
    removeItem,
} = inject("storefront");
const menuTrigger = ref(null);
const menuClose = ref(null);
const mobileSearchHidden = ref(false);
let mobileHeader;
let scrollReference = 0;

function resetSearchVisibility() {
    scrollReference = Math.max(0, window.scrollY);
    mobileSearchHidden.value = false;
}

function updateSearchVisibility() {
    const position = Math.max(0, Math.min(window.scrollY, document.documentElement.scrollHeight - window.innerHeight));
    if (!mobileHeader.matches || position <= 16 || searchFocused.value || panel.value) {
        resetSearchVisibility();
        return;
    }

    const distance = position - scrollReference;
    if (Math.abs(distance) < 8) return;
    mobileSearchHidden.value = distance > 0;
    scrollReference = position;
}

onMounted(() => {
    mobileHeader = window.matchMedia("(width < 768px)");
    resetSearchVisibility();
    window.addEventListener("scroll", updateSearchVisibility, { passive: true });
    mobileHeader.addEventListener("change", resetSearchVisibility);
});

onUnmounted(() => {
    window.removeEventListener("scroll", updateSearchVisibility);
    mobileHeader?.removeEventListener("change", resetSearchVisibility);
    window.clearTimeout(suggestionBlurTimer);
});
watch(panel, (current, previous) => {
    if (current === "menu") menuClose.value?.focus({ preventScroll: true });
    if (!current && previous === "menu") menuTrigger.value?.focus({ preventScroll: true });
}, { flush: "post" });
function homeClick(event) {
    if (usePage().url === '/') { event.preventDefault(); closePanel(); window.scrollTo({ top: 0, behavior: 'smooth' }); }
}
let suggestionBlurTimer;
function focusSearch() {
    window.clearTimeout(suggestionBlurTimer);
    searchFocused.value = true;
}
function blurSearch() {
    suggestionBlurTimer = window.setTimeout(closeSearchSuggestions, 180);
}
const page = usePage();
watch(() => page.url, resetSearchVisibility);
const settings = computed(() => page.props.storeSettings || page.props.settings || {});
const user = computed(() => usePage().props.auth.user);
const accountUrl = computed(() =>
    user.value
        ? user.value.is_admin
            ? "/admin/dashboard"
            : "/my-account"
        : "/login",
);
const navigation = [
    { label: "Home", href: "/", icon: House },
    { label: "Offers", href: "/products?collection=offers", icon: Flame },
    { label: "New arrivals", href: "/products?collection=new", icon: Tag },
    { label: "Brands", href: "/brands", icon: BadgeCheck },
    { label: "About us", href: "/policies/about-us", icon: Info },
    { label: "Support", href: "/contact", icon: Headphones },
];
const currentLocation = computed(() => new URL(page.url, "https://storefront.invalid"));
function isActive(href) {
    const target = new URL(href, currentLocation.value);
    return currentLocation.value.pathname === target.pathname
        && currentLocation.value.searchParams.get("collection") === target.searchParams.get("collection");
}
function beginCheckout() {
    if (!cart.value.length) return;
    window.sessionStorage.setItem(
        "storefront-cart",
        JSON.stringify(cart.value),
    );
    router.visit("/checkout");
}
</script>
<template>
    <header id="siteHeader" class="store-site-header sticky top-0 z-50 text-ink shadow-sm"
        :class="{ 'store-header-search-hidden': mobileSearchHidden }">
        <div class="store-topbar">
            <div class="store-topbar-inner mx-auto max-w-7xl px-4">
                <span>Welcome to {{ settings.company_name || "our store" }}</span>
                <nav aria-label="About the store">
                    <Link href="/policies/about-us">About Us</Link>
                    <Link v-if="page.props.hasMissionVision" href="/policies/mission-vision">Mission &amp; Vision</Link>
                </nav>
            </div>
        </div>
        <div class="store-header-main">
            <div class="store-header-row mx-auto max-w-7xl px-4">
                <div class="store-header-brand">
                    <button ref="menuTrigger" type="button" class="store-header-menu" aria-label="Open menu"
                        aria-controls="menuSidebar" :aria-expanded="panel === 'menu'" data-no-spinner @click="openPanel('menu')">
                        <Menu :size="22" aria-hidden="true" />
                    </button>
                    <Link href="/" @click="homeClick" class="store-header-logo">
                    <img v-if="settings.header_logo" :src="settings.header_logo" :alt="settings.company_name"
                        class="store-header-logo-image" />
                    <span v-else class="truncate text-lg font-extrabold lg:text-xl">{{ settings.company_name || 'Store' }}</span>
                    </Link>
                </div>
                <form class="store-header-search relative w-full" role="search" @submit.prevent="closeSearchSuggestions(); submitSearch()">
                    <div class="store-search-field flex overflow-hidden rounded-full">
                        <input v-model="query" @focus="focusSearch" @blur="blurSearch" @keydown.esc="closeSearchSuggestions"
                            type="search" aria-label="Search products" placeholder="Search for products…"
                            class="min-w-0 flex-1 px-4 py-2 outline-none" />
                        <button type="submit" aria-label="Search" class="store-search-submit grid w-12 shrink-0 place-items-center"><Search :size="19" /></button>
                    </div>
                    <div v-if="searchFocused && query.trim()" class="absolute inset-x-0 top-full z-20 mt-2 max-h-80 overflow-auto rounded-xl border border-stone bg-white shadow-xl">
                        <Link v-for="product in searchSuggestions" :key="product.id" :href="product.url" @click="closeSearchSuggestions"
                            class="flex items-center gap-3 border-b border-stone px-3 py-2 text-sm hover:bg-blush">
                            <img v-if="product.image" :src="product.image" alt="" class="h-10 w-10 rounded-md object-cover" />
                            <span class="flex-1">{{ product.name }}</span><span class="font-semibold">{{ taka(product.price) }}</span>
                        </Link>
                        <p v-if="!searchSuggestions.length" class="p-3 text-sm text-muted">No products found.</p>
                    </div>
                </form>
                <div class="store-header-actions">
                    <details v-if="user" class="account-menu">
                        <summary aria-label="Account" class="flex cursor-pointer flex-col items-center gap-0.5 whitespace-nowrap store-header-action-label hover:text-brand">
                            <UserRound :size="20" /><span>Account</span>
                        </summary>
                        <div class="account-dropdown">
                            <div class="account-dropdown-heading"><strong>{{ user.name }}</strong></div>
                            <Link :href="accountUrl">My account</Link>
                            <Link v-if="!user.is_admin" href="/my-orders">My orders</Link>
                            <Link href="/logout" method="post" as="button">Sign out</Link>
                        </div>
                    </details>
                    <Link v-else :href="accountUrl" aria-label="Sign in" class="flex flex-col items-center gap-0.5 whitespace-nowrap store-header-action-label hover:text-brand">
                        <UserRound :size="20" /><span>Sign in</span>
                    </Link>
                    <Link href="/track-order" class="store-header-track-order flex-col items-center gap-0.5 store-header-action-label hover:text-brand"
                        aria-label="Track Order" :aria-current="isActive('/track-order') ? 'page' : undefined">
                        <PackageSearch :size="20" aria-hidden="true" /><span class="hidden sm:block">Track Order</span>
                    </Link>
                    <button type="button" @click="openPanel('cart')" class="relative flex flex-col items-center gap-0.5 store-header-action-label hover:text-brand" aria-label="Cart">
                        <ShoppingCart :size="20" /><span class="hidden sm:block">Cart</span>
                        <span class="absolute -right-2 -top-1 rounded-full bg-brand px-1 text-[9px] text-white">{{ cartCount }}</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <aside
        id="menuSidebar"
        aria-label="Store menu"
        @keydown.esc.stop="closePanel"
        :inert="panel !== 'menu'"
        :aria-hidden="panel !== 'menu'"
        :class="panel === 'menu' ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-[60] flex w-[85%] max-w-sm flex-col bg-white shadow-2xl transition-transform duration-300 ease-out motion-reduce:transition-none"
    >
        <div
            class="flex items-center justify-between gap-4 border-b border-stone px-5 py-4"
        >
            <img
                :src="settings.header_logo"
                v-if="settings.header_logo"
                :alt="settings.company_name"
                class="h-6 w-auto min-w-0 max-w-[210px] object-contain object-left"
            />
            <button
                ref="menuClose"
                type="button"
                data-no-spinner
                @click="closePanel"
                class="close-panel shrink-0 rounded-full p-2 hover:bg-blush"
                aria-label="Close menu"
            >
                <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>
        </div>

        <p class="px-5 pb-1 pt-4 text-[11px] font-bold uppercase tracking-[0.18em] text-muted">Categories</p>
        <nav aria-label="Store links" class="store-mobile-links grid grid-cols-2 gap-1 border-b border-stone px-4 py-2">
            <Link v-for="item in navigation" :key="item.href" :href="item.href" @click="closePanel"
                class="store-navigation-link" :aria-current="isActive(item.href) ? 'page' : undefined">
                <component :is="item.icon" :size="17" aria-hidden="true" />{{ item.label }}
            </Link>
        </nav>
        <Link href="/categories" @click="closePanel" class="border-b border-stone px-5 py-3 text-sm font-bold text-brand-dark">View all categories</Link>
        <StoreNavigation mobile />

        <div class="space-y-3 border-t border-stone bg-blush px-5 py-5 text-sm">
            <component :is="user?.is_admin ? 'a' : Link"
                :href="accountUrl"
                class="flex items-center gap-3 hover:text-maroon"
            >
                <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z"
                    />
                </svg>
                {{ user ? "My account" : "Sign in / Create account" }}
            </component>
            <Link href="/track-order" class="flex items-center gap-3 hover:text-maroon" @click="closePanel">
                <PackageSearch :size="20" aria-hidden="true" />
                Track Order
            </Link>
            <a
                :href="'tel:' + settings.phone_one"
                v-if="settings.phone_one"
                class="flex items-center gap-3 hover:text-maroon"
            >
                <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106a1.125 1.125 0 00-1.173.417l-.97 1.293a1.125 1.125 0 01-1.21.38 12.035 12.035 0 01-7.143-7.143 1.125 1.125 0 01.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"
                    />
                </svg>
                {{ settings.phone_one }}
            </a>
        </div>
    </aside>

    <aside
        id="cartSidebar"
        :inert="panel !== 'cart'"
        :aria-hidden="panel !== 'cart'"
        :class="panel === 'cart' ? 'translate-x-0' : 'translate-x-full'"
        class="fixed inset-y-0 right-0 z-[60] flex w-[90%] max-w-md flex-col bg-white shadow-2xl transition-transform duration-300 ease-out"
    >
        <div
            class="flex items-center justify-between border-b border-stone px-5 py-4"
        >
            <h2 class="font-serif text-2xl font-semibold">
                Your cart
                <span
                    id="cartHeadCount"
                    class="font-sans text-base font-normal text-muted"
                    >({{ cartCount }})</span
                >
            </h2>
            <button
                @click="closePanel"
                class="close-panel rounded-full p-2 hover:bg-blush"
                aria-label="Close cart"
            >
                <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>
        </div>

        <div
            v-if="cart.length"
            class="border-b border-stone bg-blush px-5 py-3"
        >
            <p class="mb-2 text-xs">
                {{
                    subtotal >= 5000
                        ? "You’ve unlocked free delivery"
                        : "Add " +
                          taka(5000 - subtotal) +
                          " more for free delivery"
                }}
            </p>
            <div class="h-1.5 overflow-hidden rounded-full bg-stone">
                <div
                    class="h-full bg-maroon transition-all"
                    :style="{
                        width: Math.min(100, (subtotal / 5000) * 100) + '%',
                    }"
                ></div>
            </div>
        </div>
        <ul
            v-if="cart.length"
            class="no-scrollbar flex-1 divide-y divide-stone overflow-y-auto px-5"
        >
            <li v-for="item in cart" :key="item.key" class="flex gap-4 py-5">
                <img
                    v-if="item.image"
                    :src="item.image"
                    :alt="item.name"
                    class="h-28 w-20 shrink-0 object-cover"
                />
                <span
                    v-else
                    class="grid h-28 w-20 shrink-0 place-items-center bg-blush text-center text-[10px] text-muted"
                    >No image</span
                >
                <div class="flex flex-1 flex-col">
                    <div class="flex justify-between gap-2">
                        <span class="text-sm font-medium">{{ item.name }}</span
                        ><button
                            @click="removeItem(item)"
                            :aria-label="'Remove ' + item.name"
                            class="p-1"
                        >
                            <Trash2 :size="16" />
                        </button>
                    </div>
                    <p
                        v-if="item.variant_label"
                        class="mt-1 text-xs text-muted"
                    >
                        {{ item.variant_label }}
                    </p>
                    <div
                        class="mt-auto flex items-center justify-between gap-2 pt-3"
                    >
                        <div
                            class="flex items-center rounded-full border border-stone"
                        >
                            <button
                                @click="
                                    item.qty > 1 ? item.qty-- : removeItem(item)
                                "
                                class="h-8 w-8"
                                aria-label="Decrease quantity"
                            >
                                −</button
                            ><span class="w-6 text-center text-sm">{{
                                item.qty
                            }}</span
                            ><button
                                @click="item.qty++"
                                class="h-8 w-8"
                                aria-label="Increase quantity"
                            >
                                +
                            </button>
                        </div>
                        <span class="text-sm font-semibold">{{
                            taka(item.price * item.qty)
                        }}</span>
                    </div>
                </div>
            </li>
        </ul>
        <p
            v-else
            class="flex flex-1 items-center justify-center px-8 text-center text-sm text-muted"
        >
            Your cart is empty.
        </p>
        <div v-if="cart.length" class="border-t border-stone px-5 py-5">
            <div class="mb-1 flex justify-between">
                <span>Subtotal</span><strong>{{ taka(subtotal) }}</strong>
            </div>
            <p class="mb-4 text-xs text-muted">
                Delivery is free on orders over ৳5,000.
            </p>
            <button
                @click="beginCheckout"
                class="w-full rounded-full bg-olive-dark py-3 text-sm font-medium text-white hover:bg-maroon"
            >
                Checkout
            </button>
            <p class="mt-4 text-center text-[11px] text-muted">
                Cash on delivery
            </p>
        </div>
    </aside>

    <button v-if="panel" id="overlay" type="button" aria-label="Close sidebar" @click="closePanel" class="fixed inset-0 z-50 border-0 bg-black/50"></button>
</template>

<style scoped>
.account-menu {
    position: relative;
}
.account-menu summary {
    list-style: none;
}
.account-menu summary::-webkit-details-marker {
    display: none;
}
.account-trigger {
    display: flex;
    min-height: 42px;
    align-items: center;
    gap: 8px;
    border-radius: 999px;
    padding: 3px 9px 3px 3px;
    color: #0f172a;
    cursor: pointer;
}
.account-trigger:hover,
.account-menu[open] .account-trigger {
    background: #f7f0ed;
}
.account-initials {
    display: grid;
    width: 35px;
    height: 35px;
    place-items: center;
    border-radius: 50%;
    background: var(--store-forest);
    color: white;
    font-size: 11px;
    font-weight: 700;
}
.account-name {
    max-width: 115px;
    overflow: hidden;
    font-size: 11px;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.account-dropdown {
    position: absolute;
    z-index: 60;
    top: calc(100% + 10px);
    right: 0;
    display: grid;
    width: 220px;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: white;
    padding: 7px;
    box-shadow: 0 16px 38px #21171120;
}
.account-dropdown-heading {
    display: grid;
    gap: 4px;
    border-bottom: 1px solid #e2e8f0;
    padding: 10px 10px 12px;
}
.account-dropdown-heading strong {
    overflow: hidden;
    color: #0f172a;
    font-size: 12px;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.account-dropdown-heading span {
    overflow: hidden;
    color: #475569;
    font-size: 10px;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.account-dropdown :deep(a),
.account-dropdown :deep(button) {
    display: flex;
    min-height: 37px;
    align-items: center;
    border: 0;
    border-radius: 7px;
    background: transparent;
    padding: 0 10px;
    color: #334155;
    font-size: 11px;
    text-align: left;
}
.account-dropdown :deep(a:hover),
.account-dropdown :deep(button:hover) {
    background: var(--store-sage);
    color: var(--store-forest);
}
@media (max-width: 640px) {
    .account-name {
        display: none;
    }
    .account-trigger {
        gap: 4px;
        padding-right: 5px;
    }
}
</style>
