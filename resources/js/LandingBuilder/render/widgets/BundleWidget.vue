<script setup>
// Product bundle (combo). Prices come from the server catalog; the discount is applied again
// by the server at checkout when all bundle products are in the order.
import { computed } from "vue";
import { Plus } from "@lucide/vue";
import { money, placeholderImage, useLanding } from "../context";
import { addBundleToCart } from "../cart";

const props = defineProps({ node: { type: Object, required: true } });
const lp = useLanding();
const p = computed(() => props.node.props || {});
const editing = computed(() => lp.mode === "edit");
const bundle = computed(() => lp.catalog?.bundles?.[p.value.bundleId] || null);
const products = computed(() => (bundle.value?.productIds || []).map((id) => lp.catalog?.products?.[id]).filter(Boolean));
function buy() {
    if (editing.value || !bundle.value) return;
    addBundleToCart(products.value);
}
</script>

<template>
    <div class="lp-bundle">
        <template v-if="bundle && bundle.available && products.length">
            <div class="lp-bundle-items">
                <template v-for="(product, index) in products" :key="product.id">
                    <span v-if="index" class="lp-bundle-plus" aria-hidden="true"><Plus :size="20" /></span>
                    <a class="lp-bundle-item" :href="product.url" @click="editing && $event.preventDefault()">
                        <img :src="product.image || placeholderImage()" :alt="product.name" loading="lazy" />
                        <strong>{{ product.name }}</strong>
                        <small>{{ money(product.price) }}</small>
                    </a>
                </template>
            </div>
            <div class="lp-bundle-total">
                <div><small>আলাদা কিনলে</small><del>{{ money(bundle.original) }}</del></div>
                <div><small>কম্বো মূল্য</small><strong>{{ money(bundle.price) }}</strong></div>
                <span v-if="bundle.discount" class="lp-off">সাশ্রয় {{ money(bundle.discount) }}</span>
                <button type="button" class="lp-btn lp-btn-lg" @click="buy">{{ p.buttonText || "কম্বো অর্ডার করুন" }}</button>
                <small class="lp-bundle-note">ছাড়টি চেকআউটে স্বয়ংক্রিয়ভাবে যোগ হবে।</small>
            </div>
        </template>
        <div v-else class="lp-placeholder">{{ editing ? "Choose an active bundle (Smart Generator → Bundles) and set its ID in the panel." : "" }}</div>
    </div>
</template>
