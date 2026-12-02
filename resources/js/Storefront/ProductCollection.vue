<script setup>
import HomeProductCard from "./Components/HomeProductCard.vue";
import { computed, provide } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import { ArrowRight, Tag } from "@lucide/vue";
import StorefrontLayout from "./StorefrontLayout.vue";
import { createStorefrontContext } from "./storefrontContext";

const props = defineProps({
    products: Object,
    collection: { type: String, default: "" },
    brands: Array,
    brand: String,
});
const storefront = createStorefrontContext();
provide("storefront", storefront);
const titles = {
    offers: "Special offers",
    new: "New arrivals",
    bestsellers: "Best sellers",
    "top-rated": "Top rated products",
    best: "Featured products",
};
const title = computed(() => props.brands ? "Brands" : props.brand || titles[props.collection] || "All products");
</script>

<template>
    <Head :title="title" />
    <StorefrontLayout>
        <section class="mx-auto max-w-7xl px-4 py-8 lg:py-10">
            <div class="mb-6 flex items-end justify-between gap-4">
                <h1 class="flex items-center gap-2 text-xl font-extrabold text-ink sm:text-2xl"><Tag :size="22" class="text-brand" aria-hidden="true" />{{ title }}</h1>
                <p v-if="products" class="text-sm text-muted">{{ products.total }} products</p>
            </div>
            <template v-if="brands">
                <div v-if="brands.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    <Link v-for="item in brands" :key="item.id" :href="`/products?brand=${item.id}`"
                        class="flex min-h-24 items-center justify-between gap-2 rounded-2xl border border-stone bg-blush px-4 py-3 font-bold text-ink transition hover:border-brand hover:text-brand-dark">
                        {{ item.name }} <ArrowRight :size="17" class="shrink-0 text-brand" aria-hidden="true" />
                    </Link>
                </div>
                <p v-else class="py-16 text-center text-muted">No brands found.</p>
            </template>
            <template v-else-if="products">
                <div v-if="products.data.length" class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                    <HomeProductCard v-for="product in products.data" :key="product.id" :product="product" />
                </div>
                <p v-else class="py-16 text-center text-muted">No products in this collection yet.</p>
            </template>
            <nav v-if="products?.last_page > 1" :aria-label="title" class="mt-12 flex flex-wrap justify-center gap-2">
                <template v-for="(link, index) in products.links" :key="index">
                    <Link v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined" class="rounded-lg border px-4 py-2 text-sm" :class="link.active ? 'border-brand bg-brand text-white' : 'bg-white hover:bg-blush'" v-html="link.label" />
                    <span v-else class="border px-4 py-2 text-sm text-neutral-400" v-html="link.label" />
                </template>
            </nav>
        </section>
    </StorefrontLayout>
</template>
