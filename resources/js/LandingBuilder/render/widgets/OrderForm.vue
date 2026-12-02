<script setup>
// Landing page order form. It submits to the store's existing POST /checkout, so the
// order is validated, priced and saved by the normal checkout (stock, variants, shipping,
// coupons, IP blocking, SSLCommerz, tracking) and appears in Orders like any other order.
import { computed, onBeforeUnmount, ref, watch } from "vue";
import axios from "axios";
import { router, usePage } from "@inertiajs/vue3";
import { Minus, Plus } from "@lucide/vue";
import { money, placeholderImage, productState, selectedVariant, stockOf, unitPrice, useLanding } from "../context";
import { syncIncomplete, finishIncompleteSync } from "../../../Storefront/incompleteOrder";

const props = defineProps({ node: { type: Object, required: true } });
const lp = useLanding();
const page = usePage();
const p = computed(() => props.node.props || {});
const editing = computed(() => lp.mode === "edit");
const store = computed(() => lp.store || {});

const choices = computed(() => {
    const ids = [Number(p.value.productId) || Number(lp.catalog?.pageProductId) || 0, ...(p.value.productIds || []).map(Number)];
    return [...new Set(ids.filter(Boolean))].map((id) => lp.catalog?.products?.[id]).filter(Boolean);
});
const chosenId = ref(null);
watch(choices, (list) => { if (!list.some((item) => item.id === chosenId.value)) chosenId.value = list[0]?.id ?? null; }, { immediate: true });
const product = computed(() => choices.value.find((item) => item.id === chosenId.value) || null);
const state = computed(() => productState(lp, product.value));
const variant = computed(() => selectedVariant(product.value, state.value));
const price = computed(() => unitPrice(product.value, variant.value));
const stock = computed(() => stockOf(product.value, variant.value));

const customer = page.props.customer || {};
const form = ref({ customer_name: customer.name || "", phone: customer.phone || "", email: customer.email || "", address: customer.address || "", area: "inside_dhaka", payment_method: "cash_on_delivery", customer_note: "", coupon_code: "", policy_accepted: true });
const errors = ref({});
const processing = ref(false);
const discount = ref(0);
const couponMessage = ref("");

const subtotal = computed(() => price.value * (state.value.qty || 1));
const delivery = computed(() => {
    if (subtotal.value >= Number(store.value.freeShippingThreshold || 5000)) return 0;
    return Number(store.value.shipping?.[form.value.area] ?? (form.value.area === "inside_dhaka" ? 80 : 150));
});
const total = computed(() => Math.max(0, subtotal.value - discount.value) + delivery.value);
const online = computed(() => p.value.payment === "both" && store.value.sslcommerzAvailable);

function setQty(value) {
    state.value.qty = Math.max(1, Math.min(Math.max(1, stock.value || 1), Math.round(Number(value) || 1)));
}
const items = () => (product.value ? [{ product_id: product.value.id, variant_id: variant.value?.id || null, quantity: state.value.qty }] : []);

async function applyCoupon() {
    couponMessage.value = "";
    discount.value = 0;
    if (!form.value.coupon_code.trim() || editing.value || !product.value) return;
    try {
        const { data } = await axios.post("/checkout/discounts", { coupon_code: form.value.coupon_code, items: items() });
        discount.value = Number(data.discount_amount || 0);
        couponMessage.value = discount.value ? `কুপন প্রয়োগ হয়েছে: -${money(discount.value)}` : "এই কুপনে কোনো ছাড় নেই।";
    } catch (error) {
        couponMessage.value = Object.values(error.response?.data?.errors || {})[0]?.[0] || "কুপনটি সঠিক নয়।";
    }
}

// Capture incomplete orders the same way the checkout page does.
let syncTimer;
watch(() => [form.value.customer_name, form.value.phone, form.value.address, chosenId.value, variant.value?.id, state.value.qty], () => {
    if (editing.value || !product.value || !form.value.phone) return;
    clearTimeout(syncTimer);
    syncTimer = setTimeout(() => syncIncomplete([{ id: product.value.id, variant_id: variant.value?.id || null, qty: state.value.qty }], form.value), 800);
});
onBeforeUnmount(() => clearTimeout(syncTimer));

// Errors not already shown under their own field.
const inlineKeys = ["customer_name", "phone", "email", "address", "variant", "items.0.variant_id", "policy_accepted", "coupon_code"];
const errorList = computed(() => [...new Set(Object.entries(errors.value).filter(([key]) => !inlineKeys.includes(key)).map(([, value]) => value).flat())]);
async function submit() {
    if (editing.value) return;
    errors.value = {};
    if (!product.value) return (errors.value = { items: "Product not available." });
    if (product.value.variants?.length && !variant.value) return (errors.value = { variant: "অনুগ্রহ করে একটি অপশন বাছাই করুন।" });
    if (stock.value < 1) return (errors.value = { items: "দুঃখিত, এই পণ্যটি এখন স্টকে নেই।" });
    processing.value = true;
    await finishIncompleteSync();
    router.post("/checkout", {
        ...form.value,
        email: form.value.email || null,
        coupon_code: form.value.coupon_code || null,
        customer_note: form.value.customer_note || null,
        policy_accepted: form.value.policy_accepted,
        landing_page_id: lp.page?.id || null,
        items: items(),
    }, {
        preserveScroll: true,
        preserveState: true,
        onError: (bag) => { errors.value = bag; },
        onFinish: () => { processing.value = false; },
    });
}
</script>

<template>
    <form :class="['lp-order', p.layout === 'stacked' && 'is-stacked']" novalidate @submit.prevent="submit">
        <div style="grid-column:1/-1" v-if="p.title || p.subtitle">
            <h3 v-if="p.title" class="lp-order-title">{{ p.title }}</h3>
            <p v-if="p.subtitle" class="lp-order-sub">{{ p.subtitle }}</p>
        </div>
        <div v-if="!product" class="lp-placeholder" style="grid-column:1/-1">{{ editing ? "Choose the product for this order form (or set the page product in Page settings)." : "This product is not available right now." }}</div>
        <template v-else>
            <div class="lp-order-fields">
                <div v-if="choices.length > 1" class="lp-field-row">
                    <span>পণ্য বাছাই করুন</span>
                    <div class="lp-choice-products">
                        <label v-for="item in choices" :key="item.id" :class="['lp-radio', chosenId === item.id && 'is-active']"><input v-model="chosenId" type="radio" :value="item.id" /><span>{{ item.name }}</span><span>{{ money(item.price) }}</span></label>
                    </div>
                </div>
                <div v-if="p.showVariations !== false && product.variants?.length" class="lp-field-row">
                    <span>অপশন</span>
                    <div class="lp-variant-options">
                        <button v-for="option in product.variants" :key="option.id" type="button" :class="['lp-chip', state.variantId === option.id && 'is-active']" :disabled="option.stock < 1" @click="state.variantId = option.id">{{ option.label }}</button>
                    </div>
                    <small v-if="errors.variant || errors['items.0.variant_id']" class="lp-error">{{ errors.variant || errors["items.0.variant_id"] }}</small>
                </div>
                <div v-if="p.showQuantity !== false" class="lp-field-row">
                    <span>পরিমাণ</span>
                    <div class="lp-qty" style="align-self:flex-start">
                        <button type="button" aria-label="Decrease" @click="setQty(state.qty - 1)"><Minus :size="16" /></button>
                        <input type="number" min="1" :value="state.qty" aria-label="Quantity" @change="setQty($event.target.value)" />
                        <button type="button" aria-label="Increase" @click="setQty(state.qty + 1)"><Plus :size="16" /></button>
                    </div>
                </div>
                <label class="lp-field-row"><span>{{ p.nameLabel }} *</span><input v-model="form.customer_name" class="lp-input" autocomplete="name" maxlength="160" required /><small v-if="errors.customer_name" class="lp-error">{{ errors.customer_name }}</small></label>
                <label class="lp-field-row"><span>{{ p.phoneLabel }} *</span><input v-model="form.phone" class="lp-input" type="tel" inputmode="tel" autocomplete="tel" maxlength="40" placeholder="01XXXXXXXXX" required /><small v-if="errors.phone" class="lp-error">{{ errors.phone }}</small></label>
                <label v-if="p.showEmail" class="lp-field-row"><span>ইমেইল</span><input v-model="form.email" class="lp-input" type="email" autocomplete="email" /><small v-if="errors.email" class="lp-error">{{ errors.email }}</small></label>
                <label class="lp-field-row"><span>{{ p.addressLabel }} *</span><textarea v-model="form.address" class="lp-textarea" rows="2" autocomplete="street-address" maxlength="2000" required></textarea><small v-if="errors.address" class="lp-error">{{ errors.address }}</small></label>
                <div class="lp-field-row">
                    <span>ডেলিভারি এলাকা</span>
                    <div class="lp-radio-group">
                        <label :class="['lp-radio', form.area === 'inside_dhaka' && 'is-active']"><input v-model="form.area" type="radio" value="inside_dhaka" /><span>ঢাকার ভিতরে</span><span>{{ money(store.shipping?.inside_dhaka ?? 80) }}</span></label>
                        <label :class="['lp-radio', form.area === 'outside_dhaka' && 'is-active']"><input v-model="form.area" type="radio" value="outside_dhaka" /><span>ঢাকার বাইরে</span><span>{{ money(store.shipping?.outside_dhaka ?? 150) }}</span></label>
                    </div>
                </div>
                <label v-if="p.showNote" class="lp-field-row"><span>অর্ডার নোট (ঐচ্ছিক)</span><textarea v-model="form.customer_note" class="lp-textarea" rows="2" maxlength="2000"></textarea></label>
            </div>

            <div class="lp-order-summary">
                <h4>অর্ডার সারাংশ</h4>
                <div class="lp-order-line">
                    <img :src="variant?.image || product.image || placeholderImage()" :alt="product.name" />
                    <div><strong>{{ product.name }}</strong><small v-if="variant">{{ variant.label }} · </small><small>{{ state.qty }} × {{ money(price) }}</small></div>
                </div>
                <div class="lp-order-row"><span>সাবটোটাল</span><span>{{ money(subtotal) }}</span></div>
                <div v-if="discount" class="lp-order-row" style="color:#059669"><span>ছাড়</span><span>-{{ money(discount) }}</span></div>
                <div class="lp-order-row"><span>ডেলিভারি চার্জ</span><span>{{ delivery ? money(delivery) : "ফ্রি" }}</span></div>
                <div class="lp-order-row lp-order-total"><span>সর্বমোট</span><span>{{ money(total) }}</span></div>
                <div v-if="p.showCoupon" class="lp-field-row">
                    <div style="display:flex;gap:8px"><input v-model="form.coupon_code" class="lp-input" placeholder="কুপন কোড" maxlength="60" /><button type="button" class="lp-btn lp-btn-outline lp-btn-sm" style="align-self:stretch" @click="applyCoupon">Apply</button></div>
                    <small v-if="couponMessage || errors.coupon_code" class="lp-rating-label">{{ errors.coupon_code || couponMessage }}</small>
                </div>
                <div v-if="online" class="lp-radio-group">
                    <label :class="['lp-radio', form.payment_method === 'cash_on_delivery' && 'is-active']"><input v-model="form.payment_method" type="radio" value="cash_on_delivery" /><span>ক্যাশ অন ডেলিভারি</span></label>
                    <label :class="['lp-radio', form.payment_method === 'sslcommerz' && 'is-active']"><input v-model="form.payment_method" type="radio" value="sslcommerz" /><span>অনলাইন পেমেন্ট (bKash, Nagad, Card)</span></label>
                </div>
                <label class="lp-check"><input v-model="form.policy_accepted" type="checkbox" /><span>আমি <a v-for="(policy, index) in store.policies || []" :key="policy.slug" :href="`/policies/${policy.slug}`" target="_blank">{{ policy.title }}{{ index < (store.policies || []).length - 1 ? ", " : "" }}</a><template v-if="!(store.policies || []).length">শর্তাবলী</template> মেনে নিচ্ছি</span></label>
                <small v-if="errors.policy_accepted" class="lp-error">{{ errors.policy_accepted }}</small>
                <ul v-if="errorList.length" class="lp-error" role="alert" style="margin:0;padding-left:18px"><li v-for="message in errorList" :key="message">{{ message }}</li></ul>
                <button type="submit" class="lp-btn lp-btn-lg lp-btn-full" :disabled="processing || stock < 1">{{ processing ? "অর্ডার হচ্ছে..." : stock < 1 ? "স্টক আউট" : `${p.buttonText} — ${money(total)}` }}</button>
                <small v-if="editing" class="lp-rating-label" style="text-align:center">Preview: orders can be placed on the published page.</small>
            </div>
        </template>
    </form>
</template>
