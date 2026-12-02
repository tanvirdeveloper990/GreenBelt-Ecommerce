<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { businessInfo, money, productFor, productState, scrollToTarget, selectedVariant, unitPrice, useLanding } from "../context";
import { addToCart } from "../cart";
import Icon from "../Icon.vue";

const props = defineProps({ node: { type: Object, required: true } });
const lp = useLanding();
const p = computed(() => props.node.props || {});
const editing = computed(() => lp.mode === "edit");
const product = computed(() => productFor(lp, p.value).product);
const state = computed(() => productState(lp, product.value));
const price = computed(() => unitPrice(product.value, selectedVariant(product.value, state.value)));
const visible = ref(false);
const onScroll = () => { visible.value = window.scrollY > (Number(p.value.showAfter) || 0); };
onMounted(() => {
    if (props.node.type !== "sticky-buy" || editing.value) return;
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
});
onBeforeUnmount(() => window.removeEventListener("scroll", onScroll));

function buy() {
    if (editing.value) return;
    if (p.value.action !== "checkout" && scrollToTarget(p.value.target || "#order")) return;
    if (product.value) addToCart(product.value, selectedVariant(product.value, state.value), state.value.qty || 1, { checkout: true });
}
const whatsappUrl = computed(() => {
    const phone = String(p.value.phone || businessInfo(lp).whatsapp || "").replace(/\D/g, "");
    const number = /^01\d{9}$/.test(phone) ? "88" + phone : phone;
    return number ? `https://wa.me/${number}?text=${encodeURIComponent(p.value.message || "")}` : "#";
});
</script>

<template>
    <div v-if="node.type === 'sticky-buy'" :class="['lp-sticky-buy', (visible || editing) && 'is-visible', editing && 'is-editor', p.showOn === 'mobile' && 'is-mobile-only']">
        <template v-if="p.showPrice && product">
            <img :src="product.image" :alt="product.name" />
            <div class="lp-sticky-info"><strong>{{ product.name }}</strong><span>{{ money(price) }}</span></div>
        </template>
        <button type="button" class="lp-btn" @click="buy">{{ p.text }}</button>
    </div>
    <a v-else :class="['lp-whatsapp', 'is-' + (p.position || 'right'), editing && 'is-editor']" :href="whatsappUrl" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp" @click="editing && $event.preventDefault()">
        <span v-if="p.label">{{ p.label }}</span>
        <b><Icon name="whatsapp" /></b>
    </a>
</template>
