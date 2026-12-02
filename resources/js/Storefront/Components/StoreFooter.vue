<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import { Download, Mail, MapPin, Phone, ShoppingCart } from "@lucide/vue";
import { computed, inject } from "vue";
import { installApp, installMessage, isInstalled, isInstalling } from "../appInstall";
const settings = computed(
    () => usePage().props.storeSettings || usePage().props.settings || {},
);
const categories = computed(() => usePage().props.footerCategories || []);
const phone = computed(() => settings.value.phone_two || settings.value.phone_one);
const whatsapp = computed(() => (settings.value.whatsapp || settings.value.phone_one)?.replace(/\D/g, ""));
const hasSocial = computed(() =>
    ["facebook", "instagram", "youtube", "tiktok"].some(
        (key) => settings.value[key],
    ),
);
const linkGroups = [
    {
        title: "Quick links",
        links: [
            ["Home", "/"],
            ["Products", "/products"],
            ["Categories", "/categories"],
            ["Brands", "/brands"],
            ["About Us", "/policies/about-us"],
            ["How to Buy", "/how-to-buy"],
            ["Contact Us", "/contact"],
        ],
    },
    {
        title: "Customer support",
        links: [
            ["Customer Reviews", "/customer-reviews"],
            ["Track Your Order", "/track-order"],
            ["Delivery Policy", "/policies/delivery-policy"],
            ["Return Policy", "/policies/return-policy"],
            ["Refund Policy", "/policies/refund-policy"],
            ["Terms & Conditions", "/policies/terms-and-conditions"],
            ["Privacy Policy", "/policies/privacy-policy"],
        ],
    },
];
const logo = computed(() => settings.value.footer_logo || settings.value.header_logo);
const copyrightParts = computed(() => (settings.value.copyright || "")
    .replace(/©\s*\d{4}(?![\d–-])/u, (year) => year.replace(/\d{4}/, String(new Date().getFullYear())))
    .split(/(Nexabyte IT)/i));
const { panel, openPanel, cartCount } = inject("storefront");
</script>
<template>
    <footer id="contact" class="store-footer">
        <div class="footer-grid mx-auto max-w-7xl px-4">
            <section class="footer-brand">
                <Link href="/" class="footer-logo">
                    <img v-if="logo" :src="logo" :alt="settings.company_name" loading="lazy" />
                    <span v-else>{{ settings.company_name }}</span>
                </Link>
                <p class="footer-description">
                    Leather bags, wallets and handbags for everyday carry.
                </p>
                <div v-if="hasSocial" class="footer-follow">
                    <h3 class="footer-label">Follow us</h3>
                    <div v-if="hasSocial" class="footer-socials">
                        <a
                            :href="settings.facebook"
                            v-if="settings.facebook"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Facebook"
                            class="footer-social-link"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.5V4.4c-.3 0-1.2-.1-2.2-.1-2.2 0-3.7 1.3-3.7 3.8v2.4H8v3h2.6V21h2.9z"
                                />
                            </svg>
                        </a>
                        <a
                            :href="settings.instagram"
                            v-if="settings.instagram"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Instagram"
                            class="footer-social-link"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                viewBox="0 0 24 24"
                            >
                                <rect
                                    x="3"
                                    y="3"
                                    width="18"
                                    height="18"
                                    rx="5"
                                />
                                <circle cx="12" cy="12" r="4" />
                                <circle
                                    cx="17.5"
                                    cy="6.5"
                                    r="1"
                                    fill="currentColor"
                                    stroke="none"
                                />
                            </svg>
                        </a>
                        <a
                            :href="settings.youtube"
                            v-if="settings.youtube"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="YouTube"
                            class="footer-social-link"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M21.6 7.2a2.5 2.5 0 00-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 002.4 7.2 26 26 0 002 12a26 26 0 00.4 4.8 2.5 2.5 0 001.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 001.8-1.8A26 26 0 0022 12a26 26 0 00-.4-4.8zM10 15V9l5.2 3L10 15z"
                                />
                            </svg>
                        </a>
                        <a
                            :href="settings.tiktok"
                            v-if="settings.tiktok"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="TikTok"
                            class="footer-social-link"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M16.6 5.8A4.3 4.3 0 0115.5 3h-3.1v12.4a2.6 2.6 0 11-2.6-2.6c.3 0 .5 0 .8.1V9.7a5.7 5.7 0 105 5.7V9.1a7.4 7.4 0 004.3 1.4V7.4a4.3 4.3 0 01-3.3-1.6z"
                                />
                            </svg>
                        </a>
                    </div>
                </div>
                <div class="footer-app">
                    <h3 class="footer-label">Shop on the go</h3>
                    <button type="button" class="footer-install" :disabled="isInstalled || isInstalling" @click="installApp">
                        <Download v-if="!isInstalled" :size="16" aria-hidden="true" />
                        {{ isInstalled ? "App Installed" : "Download app" }}
                    </button>
                    <p v-if="installMessage" role="status" class="footer-install-message">{{ installMessage }}</p>
                </div>
            </section>

                <section v-for="group in linkGroups" :key="group.title">
                    <h3 class="footer-heading">{{ group.title }}</h3>
                    <ul class="footer-links">
                        <li v-for="[label, href] in group.links" :key="href">
                            <Link :href="href">{{ label }}</Link>
                        </li>
                    </ul>
                </section>

            <section>
                <h3 class="footer-heading">Shop Categories</h3>
                <ul class="footer-links">
                    <li v-for="category in categories" :key="category.id">
                        <Link :href="'/categories/' + encodeURIComponent(category.slug)">{{ category.name }}</Link>
                    </li>
                </ul>
            </section>
            <section>
                <h3 class="footer-heading">Contact us</h3>
                <ul class="footer-contacts">
                    <li v-if="phone">
                        <Phone :size="17" aria-hidden="true" />
                        <div><p>Phone</p><a :href="'tel:' + phone">{{ phone }}</a></div>
                    </li>
                    <li v-if="settings.email_two">
                        <Mail :size="17" aria-hidden="true" />
                        <div><p>Email</p><a :href="'mailto:' + settings.email_two">{{ settings.email_two }}</a></div>
                    </li>
                    <li v-if="settings.address">
                        <MapPin :size="17" aria-hidden="true" />
                        <div><p>Address</p><span class="whitespace-pre-line">{{ settings.address }}</span></div>
                    </li>
                </ul>
            </section>
        </div>
        <div class="footer-bottom">
            <p class="mx-auto max-w-7xl px-4">
                <template v-for="(part, index) in copyrightParts" :key="index">
                    <strong v-if="index % 2">{{ part }}</strong>
                    <template v-else>{{ part }}</template>
                </template>
            </p>
        </div>
    </footer>

    <aside v-if="!panel" class="store-floating-actions" aria-label="Shopping and contact shortcuts">
        <button type="button" class="store-floating-action" aria-label="Open cart" data-no-spinner @click="openPanel('cart')">
            <ShoppingCart :size="19" aria-hidden="true" />
            <span v-if="cartCount" class="store-floating-count">{{ cartCount }}</span>
        </button>
        <a v-if="whatsapp" :href="'https://wa.me/' + whatsapp" class="store-floating-action store-floating-whatsapp"
            target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp">
                <svg aria-hidden="true"
                    class="h-5 w-5"
                    fill="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"
                    />
                </svg>
        </a>
    </aside>
</template>

<style scoped>
.store-footer {
    --footer-bg: #123b2b;
    --footer-secondary-bg: #0d2b20;
    --footer-accent: #e6a66b;
    --footer-text: #F8F8FA;
    --footer-muted: #C7C7C7;
    --footer-divider: #375849;
    color: var(--footer-text);
    background: var(--footer-bg);
    font-family: "Figtree", "Hind Siliguri", "Noto Sans Bengali", system-ui, sans-serif;
    font-size: .94rem;
    line-height: 1.55;
    border-top: 1px solid var(--footer-divider);
}
.footer-grid {
    display: grid;
    gap: 1.9rem;
    padding-block: clamp(2.2rem, 5vw, 4.2rem);
}
.footer-grid > *, .footer-link-groups > *, .footer-contacts div { min-width: 0; }
.footer-brand { text-align: center; }
.footer-logo { display: inline-flex; align-items: center; color: white; font-size: 1.35rem; font-weight: 700; }
.footer-logo img { width: auto; height: 60px; max-width: min(100%, 180px); object-fit: contain; }
.footer-description { max-width: 29ch; margin: .9rem auto 0; color: var(--footer-muted); }
.footer-follow, .footer-app { margin-top: 1.2rem; }
.footer-heading, .footer-label { color: var(--footer-accent); font-weight: 700; }
.footer-label { margin-bottom: .55rem; font-size: .86rem; }
.footer-heading { margin-bottom: .85rem; font-size: 1.04rem; line-height: 1.3; }
.footer-heading::after {
    display: block;
    width: 1.65rem;
    height: 2px;
    margin-top: .55rem;
    border-radius: 999px;
    background: var(--footer-accent);
    content: "";
}
.footer-socials { display: flex; flex-wrap: wrap; justify-content: center; gap: .5rem; }
.footer-social-link, .footer-install {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--footer-divider);
    border-radius: 999px;
    background: #ffffff09;
    color: #fff;
    transition: color .18s ease, background-color .18s ease, border-color .18s ease, transform .18s ease;
}
.footer-social-link { width: 2.65rem; height: 2.65rem; }
.footer-social-link:hover, .footer-install:enabled:hover {
    transform: translateY(-2px);
    border-color: var(--footer-accent);
    background: var(--footer-accent);
    color: var(--footer-secondary-bg);
}
.footer-install { gap: .5rem; min-height: 2.65rem; padding-inline: .85rem; font-size: .87rem; font-weight: 600; }
.footer-install:disabled { opacity: .7; }
.footer-install-message { max-width: 30ch; margin: .5rem auto 0; color: var(--footer-muted); }
.footer-links { display: grid; gap: .55rem; }
.footer-links a, .footer-contacts a { color: var(--footer-text); overflow-wrap: anywhere; transition: color .18s ease; }
.footer-links a:hover, .footer-contacts a:hover { color: var(--footer-accent); }
.footer-contacts { display: grid; gap: .8rem; }
.footer-contacts li { display: flex; align-items: flex-start; gap: .6rem; }
.footer-contacts svg { flex: 0 0 auto; margin-top: .18rem; color: #fff; }
.footer-contacts p { color: var(--footer-muted); font-size: .83rem; font-weight: 600; }
.footer-contacts span { overflow-wrap: anywhere; }
.footer-bottom {
    padding-block: .95rem calc(.95rem + 5.25rem + env(safe-area-inset-bottom, 0px));
    border-top: 1px solid var(--footer-divider);
    background: var(--footer-secondary-bg);
    color: var(--footer-muted);
    text-align: center;
    font-size: .86rem;
}
.footer-bottom strong { color: var(--footer-accent); font-weight: 700; }
.store-footer :is(a, button):focus-visible { outline: 2px solid var(--footer-accent); outline-offset: 3px; }
@media (min-width: 640px) {
    .footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2rem; }
    .footer-brand { text-align: left; }
    .footer-socials { justify-content: flex-start; }
    .footer-description, .footer-install-message { margin-inline: 0; }
}
@media (min-width: 1024px) {
    .footer-grid { grid-template-columns: minmax(0, 1.2fr) repeat(4, minmax(0, 1fr)); gap: clamp(1.1rem, 2.6vw, 2.6rem); }
    .footer-bottom { padding-block: 1.05rem; }
}
@media (prefers-reduced-motion: reduce) {
    .store-footer :is(a, button) { transition: none; transform: none; }
}
</style>
