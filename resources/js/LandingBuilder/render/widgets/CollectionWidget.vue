<script setup>
import { computed } from "vue";
import { money, placeholderImage, useLanding } from "../context";
import { addToCart } from "../cart";

const props = defineProps({ node: { type: Object, required: true } });
const lp = useLanding();
const p = computed(() => props.node.props || {});
const type = computed(() => props.node.type);
const editing = computed(() => lp.mode === "edit");
const products = computed(() => {
    const catalog = lp.catalog || {};
    const ids = type.value === "product-comparison" ? (p.value.productIds || []) : (catalog.collections?.[props.node.id] || []);
    return ids.map((id) => catalog.products?.[id]).filter(Boolean);
});
const categories = computed(() => (lp.catalog?.categories || []).slice(0, Number(p.value.limit) || 8));
const off = (product) => (product.oldPrice > product.price ? Math.round(((product.oldPrice - product.price) / product.oldPrice) * 100) : 0);

function cardAction(product, event) {
    if (editing.value) return event.preventDefault();
    const action = p.value.buttonAction || "checkout";
    const choices = (product.variants || []).filter((variant) => variant.stock > 0);
    // Products with several options need the product page to choose one.
    if (action === "view" || (product.variants?.length && choices.length !== 1)) {
        window.location.assign(product.url);
        return;
    }
    addToCart(product, choices[0] || null, 1, { checkout: action === "checkout" });
}
const rowLabel = { image: "", price: "Price", stock: "Stock", category: "Category", brand: "Brand", sku: "SKU", description: "Description" };
const plain = (html) => String(html || "").replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim().slice(0, 140);
</script>

<template>
    <div v-if="type === 'product-collection'">
        <h2 v-if="p.title" class="lp-collection-title">{{ p.title }}</h2>
        <div :class="['lp-products', p.layout === 'carousel' && 'is-carousel']">
            <article v-for="product in products" :key="product.id" class="lp-pcard">
                <a class="lp-pcard-img" :href="product.url" @click="editing && $event.preventDefault()">
                    <img :src="product.image || placeholderImage()" :alt="product.name" loading="lazy" decoding="async" />
                    <span v-if="off(product)" class="lp-off">-{{ off(product) }}%</span>
                </a>
                <div class="lp-pcard-body">
                    <a class="lp-pcard-name" :href="product.url" @click="editing && $event.preventDefault()">{{ product.name }}</a>
                    <div v-if="p.showPrice !== false" class="lp-pcard-price"><span>{{ money(product.price) }}</span><del v-if="product.oldPrice > product.price">{{ money(product.oldPrice) }}</del></div>
                    <button v-if="p.showButton !== false" type="button" class="lp-btn" :aria-disabled="product.stock < 1" @click="cardAction(product, $event)">{{ product.stock < 1 ? "স্টক আউট" : p.buttonText || "Order now" }}</button>
                </div>
            </article>
            <div v-if="!products.length" class="lp-placeholder" style="grid-column:1/-1">{{ editing ? "No products match these settings yet." : "" }}</div>
        </div>
    </div>

    <div v-else-if="type === 'product-categories'" class="lp-cats">
        <a v-for="category in categories" :key="category.id" class="lp-cat" :href="`/categories/${category.slug}`" @click="editing && $event.preventDefault()">
            <img :src="category.image || placeholderImage(category.name[0])" :alt="category.name" loading="lazy" />
            <strong>{{ category.name }}</strong>
            <small v-if="p.showCount">{{ category.count }} products</small>
        </a>
        <div v-if="!categories.length" class="lp-placeholder" style="grid-column:1/-1">{{ editing ? "No active categories." : "" }}</div>
    </div>

    <div v-else class="lp-compare-wrap">
        <table v-if="products.length" class="lp-compare">
            <thead><tr><th></th><th v-for="product in products" :key="product.id">{{ product.name }}</th></tr></thead>
            <tbody>
                <tr v-for="row in p.rows || []" :key="row">
                    <th>{{ rowLabel[row] }}</th>
                    <td v-for="product in products" :key="product.id">
                        <img v-if="row === 'image'" :src="product.image || placeholderImage()" :alt="product.name" loading="lazy" />
                        <template v-else-if="row === 'price'"><strong>{{ money(product.price) }}</strong> <del v-if="product.oldPrice > product.price" style="color:#9ca3af">{{ money(product.oldPrice) }}</del></template>
                        <span v-else-if="row === 'stock'" :class="['lp-stock', product.stock > 0 ? 'is-in' : 'is-out']">{{ product.stock > 0 ? "In stock" : "Out of stock" }}</span>
                        <template v-else-if="row === 'description'">{{ plain(product.description) }}</template>
                        <template v-else>{{ product[row] || "—" }}</template>
                    </td>
                </tr>
                <tr><th></th><td v-for="product in products" :key="product.id"><button type="button" class="lp-btn lp-btn-sm" style="align-self:center" @click="cardAction(product, $event)">{{ p.buttonText || "Order now" }}</button></td></tr>
            </tbody>
        </table>
        <div v-else class="lp-placeholder">{{ editing ? "Choose two or more products to compare." : "" }}</div>
    </div>
</template>
