// Shared runtime for rendered pages (editor canvas and public page).
import { inject, provide, reactive } from "vue";

const KEY = Symbol("landing-page");

/**
 * @param options { mode: 'edit'|'live', catalog, components, design, store, page, settings, actions }
 */
export function provideLanding(options) {
    const ctx = reactive({
        mode: "live",
        catalog: { products: {}, collections: {}, categories: [], reviews: [], faqs: [], pageProductId: null },
        components: {},
        store: {},
        page: {},
        settings: {},
        editingId: null,
        productStates: {},
        ...options,
    });
    provide(KEY, ctx);
    return ctx;
}

export const useLanding = () => inject(KEY);

export const money = (value, symbol = "৳") => `${symbol}${Number(value || 0).toLocaleString("en-IN", { maximumFractionDigits: 2 })}`;

/** Which product a widget shows (its own choice, otherwise the page's product). */
export function productFor(ctx, props) {
    const id = Number(props?.productId) || Number(ctx.catalog?.pageProductId) || 0;
    return { id, product: id ? ctx.catalog?.products?.[id] || null : null };
}

/** Selected variant + quantity, shared by every widget that shows the same product. */
export function productState(ctx, product) {
    if (!product) return reactive({ variantId: null, qty: 1 });
    if (!ctx.productStates[product.id]) {
        const available = (product.variants || []).filter((variant) => variant.stock > 0);
        ctx.productStates[product.id] = { variantId: available.length === 1 ? available[0].id : (available[0]?.id ?? null), qty: 1 };
    }
    return ctx.productStates[product.id];
}

export function selectedVariant(product, state) {
    if (!product?.variants?.length) return null;
    return product.variants.find((variant) => variant.id === state.variantId) || null;
}

export function unitPrice(product, variant) {
    return Number(variant ? variant.price : product?.price || 0);
}

export function stockOf(product, variant) {
    return Number(variant ? variant.stock : product?.stock || 0);
}

export function placeholderImage(text = "No image") {
    return `data:image/svg+xml;utf8,${encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600"><rect width="100%" height="100%" fill="#f1f5f9"/><text x="50%" y="50%" fill="#94a3b8" font-family="sans-serif" font-size="28" text-anchor="middle" dominant-baseline="middle">${text}</text></svg>`)}`;
}

export function scrollToTarget(target) {
    const selector = String(target || "#order").trim();
    if (!selector.startsWith("#")) return false;
    const element = document.getElementById(selector.slice(1));
    if (!element) return false;
    element.scrollIntoView({ behavior: "smooth", block: "start" });
    return true;
}

/** Business details: Quick Customize values first, then the store settings. */
export function businessInfo(ctx) {
    const own = ctx.settings?.business || {};
    const store = ctx.store || {};
    const pick = (value, fallback) => (value ? value : fallback || "");
    return {
        name: pick(own.name, store.company_name),
        logo: pick(own.logo, store.header_logo),
        footerLogo: pick(own.logo, store.footer_logo || store.header_logo),
        phone: pick(own.phone, store.phone_one),
        whatsapp: pick(own.whatsapp, store.whatsapp || store.phone_one),
        email: pick(own.email, store.email_one),
        address: pick(own.address, store.address),
        facebook: pick(own.facebook, store.facebook),
        instagram: store.instagram || "",
        youtube: store.youtube || "",
        tiktok: store.tiktok || "",
        copyright: store.copyright || "",
    };
}
