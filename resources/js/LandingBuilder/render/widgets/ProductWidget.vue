<script setup>
// Product widgets. All of them read live product data from the catalog and share the
// selected variant / quantity through productState(), so the gallery, price, buttons
// and order form always agree.
import { computed, ref, watch } from "vue";
import { Minus, Plus } from "@lucide/vue";
import { money, placeholderImage, productFor, productState, scrollToTarget, selectedVariant, stockOf, unitPrice, useLanding } from "../context";
import { addToCart } from "../cart";
import Icon from "../Icon.vue";
import Stars from "../Stars.vue";

const props = defineProps({ node: { type: Object, required: true } });
const lp = useLanding();
const p = computed(() => props.node.props || {});
const type = computed(() => props.node.type);
const editing = computed(() => lp.mode === "edit");
const resolved = computed(() => productFor(lp, p.value));
const product = computed(() => resolved.value.product);
const state = computed(() => productState(lp, product.value));
const variant = computed(() => selectedVariant(product.value, state.value));
const price = computed(() => unitPrice(product.value, variant.value));
const oldPrice = computed(() => Number(product.value?.oldPrice || 0));
const discount = computed(() => (oldPrice.value > price.value ? Math.round(((oldPrice.value - price.value) / oldPrice.value) * 100) : 0));
const stock = computed(() => (product.value?.variants?.length && !variant.value ? Number(product.value.stock) : stockOf(product.value, variant.value)));
const currency = computed(() => p.value.currency || "৳");

// Gallery
const images = computed(() => {
    const list = [...(product.value?.images || [])];
    if (variant.value?.image && !list.includes(variant.value.image)) list.unshift(variant.value.image);
    return list.length ? list : [placeholderImage(product.value ? "No image" : "Choose a product")];
});
const active = ref(0);
watch(() => variant.value?.image, (image) => {
    const index = image ? images.value.indexOf(image) : -1;
    if (index >= 0) active.value = index;
});
watch(images, () => { if (active.value >= images.value.length) active.value = 0; });

// Variants: group into colour + size when both exist.
const colors = computed(() => [...new Map((product.value?.variants || []).filter((v) => v.color).map((v) => [v.color, { name: v.color, hex: v.colorHex }])).values()]);
const sizes = computed(() => [...new Set((product.value?.variants || []).filter((v) => v.size).map((v) => v.size))]);
const grouped = computed(() => colors.value.length > 0 && sizes.value.length > 0);
function chooseVariant(id) { state.value.variantId = id; }
function choosePart(kind, value) {
    const current = variant.value || {};
    const wanted = { color: kind === "color" ? value : current.color, size: kind === "size" ? value : current.size };
    const match = product.value.variants.find((v) => v.color === wanted.color && v.size === wanted.size && v.stock > 0)
        || product.value.variants.find((v) => v[kind] === value && v.stock > 0)
        || product.value.variants.find((v) => v[kind] === value);
    if (match) state.value.variantId = match.id;
}
const partAvailable = (kind, value) => (product.value?.variants || []).some((v) => v[kind] === value && v.stock > 0);

// Quantity
function setQty(value) {
    const max = Math.max(1, stock.value || 1);
    state.value.qty = Math.max(1, Math.min(max, Math.round(Number(value) || 1)));
}

// Buttons
const buttonClass = computed(() => ["lp-btn", `lp-btn-${p.value.variant || "primary"}`, `lp-btn-${p.value.size || "lg"}`, p.value.fullWidth && "lp-btn-full"]);
function act(kind) {
    if (editing.value) return;
    if (kind === "buy" && p.value.action !== "checkout" && scrollToTarget(p.value.target || "#order")) return;
    addToCart(product.value, variant.value, state.value.qty, { checkout: kind === "buy" || p.value.after === "checkout" });
}

function single(checkout) {
    if (!editing.value) addToCart(product.value, variant.value, state.value.qty, { checkout });
}

const stockLabel = computed(() => {
    if (!product.value) return "";
    if (stock.value < 1) return { cls: "is-out", text: p.value.outText || "Out of stock" };
    if (Number(p.value.lowThreshold) && stock.value <= Number(p.value.lowThreshold)) return { cls: "is-low", text: (p.value.lowText || "Only {count} left").replace("{count}", stock.value) };
    return { cls: "is-in", text: (p.value.inText || "In stock") + (p.value.showCount ? ` (${stock.value})` : "") };
});
const discountText = computed(() => {
    const saved = Math.max(0, oldPrice.value - price.value);
    const text = p.value.format === "amount" ? money(saved) : p.value.format === "both" ? `${discount.value}% (${money(saved)})` : `${discount.value}%`;
    return `${p.value.prefix || ""}${text}${p.value.suffix || ""}`;
});
const tab = ref(0);
const tabs = computed(() => [
    p.value.showDescription !== false && { key: "description", title: p.value.descriptionTitle || "Description" },
    p.value.showSpecs && { key: "specs", title: p.value.specsTitle || "Specifications" },
    p.value.showReviews && { key: "reviews", title: p.value.reviewsTitle || "Reviews" },
].filter(Boolean));
</script>

<template>
    <div v-if="!product && type !== 'product-single'" class="lp-placeholder" style="min-height:60px">{{ editing ? "Choose a product in the panel, or set the page product in Page settings." : "" }}</div>

    <component :is="p.tag || 'h1'" v-else-if="type === 'product-title'" :class="['lp-heading', 'lp-h-' + (/^h[1-6]$/.test(p.tag) ? p.tag : 'h1')]">{{ product.name }}</component>

    <div v-else-if="type === 'product-price'" class="lp-price">
        <span>{{ money(price, currency) }}</span>
        <del v-if="p.showOld !== false && oldPrice > price">{{ money(oldPrice, currency) }}</del>
        <span v-if="p.showDiscount !== false && discount" class="lp-off">-{{ discount }}%</span>
    </div>

    <div v-else-if="type === 'product-discount'">
        <span v-if="discount || editing" class="lp-badge lp-badge-pill" :style="{ background: p.bg, color: p.color }">{{ discount ? discountText : "No discount on this product" }}</span>
    </div>

    <div v-else-if="type === 'product-description'" class="lp-text" v-html="product.description"></div>

    <div v-else-if="type === 'product-rating'" class="lp-rating"><Stars :rating="Number(p.rating) || 5" :color="p.starColor" /><span v-if="p.label" class="lp-rating-label">{{ p.label }}</span></div>

    <div v-else-if="type === 'product-sku'">{{ p.label }} <strong>{{ product.sku || "—" }}</strong></div>

    <div v-else-if="type === 'product-stock'"><span :class="['lp-stock', stockLabel.cls]">{{ stockLabel.text }}</span></div>

    <div v-else-if="type === 'product-variations'" class="lp-variants">
        <template v-if="product.variants?.length">
            <span v-if="p.label" class="lp-variants-label">{{ p.label }}<template v-if="variant">: {{ variant.label }}</template></span>
            <select v-if="p.display === 'dropdown'" class="lp-select" :value="state.variantId" @change="chooseVariant(Number($event.target.value))">
                <option v-for="option in product.variants" :key="option.id" :value="option.id" :disabled="option.stock < 1">{{ option.label }} — {{ money(option.price) }}{{ option.stock < 1 ? " (stock out)" : "" }}</option>
            </select>
            <template v-else-if="grouped">
                <div class="lp-variant-options"><button v-for="color in colors" :key="color.name" type="button" :class="['lp-chip', variant?.color === color.name && 'is-active']" :disabled="!partAvailable('color', color.name)" @click="choosePart('color', color.name)"><i v-if="color.hex" :style="{ background: color.hex }"></i>{{ color.name }}</button></div>
                <div class="lp-variant-options"><button v-for="size in sizes" :key="size" type="button" :class="['lp-chip', variant?.size === size && 'is-active']" :disabled="!partAvailable('size', size)" @click="choosePart('size', size)">{{ size }}</button></div>
            </template>
            <div v-else class="lp-variant-options">
                <button v-for="option in product.variants" :key="option.id" type="button" :class="['lp-chip', state.variantId === option.id && 'is-active']" :disabled="option.stock < 1" @click="chooseVariant(option.id)"><i v-if="option.colorHex" :style="{ background: option.colorHex }"></i>{{ option.label }}</button>
            </div>
        </template>
        <span v-else-if="editing" class="lp-rating-label">This product has no variations.</span>
    </div>

    <div v-else-if="type === 'product-quantity'" class="lp-field-row">
        <span v-if="p.label">{{ p.label }}</span>
        <div class="lp-qty">
            <button type="button" aria-label="Decrease" @click="setQty(state.qty - 1)"><Minus :size="16" /></button>
            <input type="number" min="1" :max="stock || 1" :value="state.qty" aria-label="Quantity" @change="setQty($event.target.value)" />
            <button type="button" aria-label="Increase" @click="setQty(state.qty + 1)"><Plus :size="16" /></button>
        </div>
    </div>

    <button v-else-if="type === 'add-to-cart' || type === 'buy-now'" type="button" :class="buttonClass" :aria-disabled="stock < 1" @click="act(type === 'buy-now' ? 'buy' : 'cart')">
        <Icon v-if="p.icon && p.iconPosition === 'before'" :name="p.icon" />
        <span>{{ stock < 1 && !editing ? (p.outText || "স্টক আউট") : p.text }}</span>
        <Icon v-if="p.icon && p.iconPosition !== 'before'" :name="p.icon" />
    </button>

    <div v-else-if="type === 'product-gallery'" :class="['lp-pgallery', p.thumbs === 'left' && 'is-left']">
        <div :class="['lp-gallery-main', p.zoom && 'is-zoom']"><img :src="images[active]" :alt="product.name" fetchpriority="high" /></div>
        <div v-if="p.thumbs !== 'none' && images.length > 1" class="lp-thumbs">
            <button v-for="(src, index) in images" :key="src" type="button" :class="active === index && 'is-active'" :aria-label="`Image ${index + 1}`" @click="active = index"><img :src="src" alt="" loading="lazy" /></button>
        </div>
    </div>

    <div v-else-if="type === 'product-single'">
        <div v-if="!product" class="lp-placeholder">{{ editing ? "Choose a product" : "" }}</div>
        <div v-else class="lp-psingle">
            <div v-if="p.showGallery !== false" class="lp-pgallery">
                <div class="lp-gallery-main is-zoom"><img :src="images[active]" :alt="product.name" /></div>
                <div v-if="images.length > 1" class="lp-thumbs"><button v-for="(src, index) in images" :key="src" type="button" :class="active === index && 'is-active'" @click="active = index"><img :src="src" alt="" loading="lazy" /></button></div>
            </div>
            <div class="lp-psingle-info">
                <span v-if="product.category" class="lp-rating-label">{{ product.category }}</span>
                <h2 class="lp-heading lp-h-h2">{{ product.name }}</h2>
                <div class="lp-price" style="font-size:28px;font-weight:800;color:var(--lp-color-primary)"><span>{{ money(price) }}</span><del v-if="oldPrice > price">{{ money(oldPrice) }}</del><span v-if="discount" class="lp-off">-{{ discount }}%</span></div>
                <div v-if="p.showDescription" class="lp-text" v-html="product.description"></div>
                <div v-if="p.showVariations !== false && product.variants?.length" class="lp-variants">
                    <span class="lp-variants-label">অপশন<template v-if="variant">: {{ variant.label }}</template></span>
                    <div class="lp-variant-options"><button v-for="option in product.variants" :key="option.id" type="button" :class="['lp-chip', state.variantId === option.id && 'is-active']" :disabled="option.stock < 1" @click="chooseVariant(option.id)">{{ option.label }}</button></div>
                </div>
                <div v-if="p.showQuantity !== false" class="lp-qty" style="align-self:flex-start">
                    <button type="button" aria-label="Decrease" @click="setQty(state.qty - 1)"><Minus :size="16" /></button>
                    <input type="number" min="1" :value="state.qty" aria-label="Quantity" @change="setQty($event.target.value)" />
                    <button type="button" aria-label="Increase" @click="setQty(state.qty + 1)"><Plus :size="16" /></button>
                </div>
                <span :class="['lp-stock', stock < 1 ? 'is-out' : 'is-in']">{{ stock < 1 ? "Out of stock" : "In stock" }}</span>
                <div class="lp-psingle-actions">
                    <button v-if="p.showBuyNow !== false" type="button" class="lp-btn lp-btn-lg" :aria-disabled="stock < 1" @click="single(true)">{{ p.buyNowText || "Buy now" }}</button>
                    <button v-if="p.showAddToCart !== false" type="button" class="lp-btn lp-btn-outline lp-btn-lg" :aria-disabled="stock < 1" @click="single(false)">{{ p.addToCartText || "Add to cart" }}</button>
                </div>
            </div>
        </div>
    </div>

    <div v-else-if="type === 'product-tabs'" class="lp-tabs">
        <div class="lp-tab-list" role="tablist"><button v-for="(item, index) in tabs" :key="item.key" type="button" role="tab" :class="['lp-tab', tab === index && 'is-active']" @click="tab = index">{{ item.title }}</button></div>
        <div class="lp-tab-panel">
            <div v-if="tabs[tab]?.key === 'description'" class="lp-text" v-html="product.description"></div>
            <table v-else-if="tabs[tab]?.key === 'specs'" class="lp-specs is-striped"><tbody>
                <tr v-if="product.sku"><th>SKU</th><td>{{ product.sku }}</td></tr>
                <tr v-if="product.category"><th>Category</th><td>{{ product.category }}</td></tr>
                <tr v-if="product.brand"><th>Brand</th><td>{{ product.brand }}</td></tr>
                <tr v-for="(row, index) in p.specs || []" :key="index"><th>{{ row.label }}</th><td>{{ row.value }}</td></tr>
            </tbody></table>
            <div v-else-if="tabs[tab]?.key === 'reviews'" class="lp-cards" style="--lp-cols:2;gap:16px">
                <article v-for="review in (lp.catalog?.reviews || []).slice(0, 6)" :key="review.id" class="lp-card"><Stars :rating="review.star" size="15px" /><p class="lp-card-text">{{ review.text }}</p><strong>{{ review.name }}</strong></article>
            </div>
        </div>
    </div>
</template>
