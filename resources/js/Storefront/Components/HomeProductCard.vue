<script setup>
import { computed, inject } from "vue";
import { ShoppingBag } from "@lucide/vue";
import { Link } from "@inertiajs/vue3";
import { orderNow } from "../storefrontContext";

const props = defineProps({ product: { type: Object, required: true } });
const { taka } = inject("storefront");
const outOfStock = computed(() => Number(props.product.stock) < 1);
</script>

<template>
    <article
        class="store-product-card group flex min-w-0 flex-col"
    >
        <div class="store-product-photo relative overflow-hidden bg-[#F8F8FA]">
            <Link :href="product.url" class="block aspect-square">
                <img
                    v-if="product.image"
                    :src="product.image"
                    :alt="product.name"
                    loading="lazy"
                    class="h-full w-full object-cover transition duration-300 motion-safe:group-hover:scale-[1.03]"
                />
            </Link>
        </div>
        <div class="store-product-card-body flex flex-1 flex-col">
            <p class="truncate text-[11px] capitalize text-slate-500">
                {{ product.category?.toLowerCase() }}
            </p>
            <Link
                :href="product.url"
                class="mt-0.5 line-clamp-2 min-h-[2.5rem] text-[13px] font-semibold leading-5 text-ink hover:text-brand sm:text-sm"
                >{{ product.name }}</Link
            >
            <div class="mt-1.5 flex flex-wrap items-baseline gap-x-2">
                <span class="text-sm font-bold text-ink sm:text-base">{{
                    taka(product.price)
                }}</span>
                <span
                    v-if="product.oldPrice > product.price"
                    class="text-[11px] text-muted line-through"
                    >{{ taka(product.oldPrice) }}</span
                >
            </div>
            <div class="mt-auto pt-3">
            <button
                type="button"
                @click="orderNow(product)"
                :disabled="outOfStock"
                class="store-buy-button flex w-full items-center justify-center gap-1.5"
            >
                <ShoppingBag v-if="!outOfStock" :size="16" aria-hidden="true" />
                {{ outOfStock ? "Out of stock" : "Buy Now" }}
            </button>
            </div>
        </div>
    </article>
</template>
