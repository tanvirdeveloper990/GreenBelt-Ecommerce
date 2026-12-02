<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { Mail, MapPin, Menu, Phone, ShoppingCart, X } from "@lucide/vue";
import { businessInfo, useLanding } from "../context";
import { cartCount } from "../cart";
import Icon from "../Icon.vue";

const props = defineProps({ node: { type: Object, required: true } });
const lp = useLanding();
const p = computed(() => props.node.props || {});
const editing = computed(() => lp.mode === "edit");
const biz = computed(() => businessInfo(lp));
const store = computed(() => ({ ...(lp.store || {}), company_name: biz.value.name, phone_one: biz.value.phone, email_one: biz.value.email, address: biz.value.address, facebook: biz.value.facebook }));
const logo = computed(() => p.value.logo || (props.node.type === "site-footer" ? biz.value.footerLogo : biz.value.logo));
const open = ref(false);
const scrolled = ref(false);
const count = ref(0);
const onScroll = () => { scrolled.value = window.scrollY > 40; };
onMounted(() => {
    if (editing.value) return;
    window.addEventListener("scroll", onScroll, { passive: true });
    if (p.value.showCart) count.value = cartCount();
});
onBeforeUnmount(() => window.removeEventListener("scroll", onScroll));

function go(event, link) {
    if (editing.value) return event.preventDefault();
    open.value = false;
    if (link?.startsWith("#") && link.length > 1) {
        const element = document.getElementById(link.slice(1));
        if (element) {
            event.preventDefault();
            element.scrollIntoView({ behavior: "smooth" });
        }
    }
}
const social = computed(() => {
    const own = (p.value.social || []).filter((item) => item.url);
    if (own.length) return own;
    return ["facebook", "instagram", "youtube", "tiktok"].filter((network) => store.value[network]).map((network) => ({ network, url: store.value[network] }));
});
const brandColors = { facebook: "#1877f2", instagram: "#e4405f", youtube: "#ff0000", tiktok: "#111", whatsapp: "#25d366", messenger: "#0084ff", x: "#111", linkedin: "#0a66c2", telegram: "#26a5e4" };
const year = new Date().getFullYear();
</script>

<template>
    <header v-if="node.type === 'site-header'" :class="['lp-header', p.sticky && !editing && 'is-sticky', p.transparent && !editing && 'is-transparent', scrolled && 'is-scrolled']">
        <div class="lp-header-inner">
            <a class="lp-header-logo" href="/" @click="editing && $event.preventDefault()">
                <img v-if="logo" :src="logo" :alt="store.company_name || 'Logo'" :style="{ width: p.logoWidth || '140px' }" />
                <span v-else>{{ store.company_name || "Store" }}</span>
            </a>
            <nav aria-label="Main"><a v-for="(item, index) in p.menu || []" :key="index" :href="item.link || '#'" @click="go($event, item.link)">{{ item.label }}</a></nav>
            <div class="lp-header-actions">
                <a v-if="p.phone || (p.showPhone && biz.phone)" class="lp-header-phone" :href="`tel:${p.phone || biz.phone}`"><Phone :size="16" />{{ p.phone || biz.phone }}</a>
                <a v-if="p.showCart" class="lp-header-cart" href="/checkout" aria-label="Cart" @click="editing && $event.preventDefault()"><ShoppingCart :size="18" /><b v-if="count">{{ count }}</b></a>
                <a v-if="p.ctaText" class="lp-btn" :href="p.ctaLink || '#order'" @click="go($event, p.ctaLink)">{{ p.ctaText }}</a>
                <button v-if="(p.menu || []).length" type="button" class="lp-burger" :aria-expanded="open" aria-label="Menu" @click="open = !open"><X v-if="open" :size="20" /><Menu v-else :size="20" /></button>
            </div>
            <div :class="['lp-mobile-menu', open && 'is-open']"><a v-for="(item, index) in p.menu || []" :key="index" :href="item.link || '#'" @click="go($event, item.link)">{{ item.label }}</a></div>
        </div>
    </header>

    <footer v-else class="lp-footer">
        <div class="lp-footer-grid">
            <div class="lp-footer-brand">
                <img v-if="logo" class="lp-footer-logo" :src="logo" :alt="store.company_name || 'Logo'" loading="lazy" />
                <strong v-else style="color:#fff;font-size:1.2em">{{ store.company_name }}</strong>
                <p v-if="p.about">{{ p.about }}</p>
                <div v-if="social.length" class="lp-social" style="gap:8px;margin-top:14px">
                    <a v-for="(item, index) in social" :key="index" :href="item.url" target="_blank" rel="noopener noreferrer" :aria-label="item.network" :style="{ background: brandColors[item.network] || '#334155' }" @click="editing && $event.preventDefault()"><Icon :name="item.network" /></a>
                </div>
            </div>
            <div v-for="(column, index) in p.columns || []" :key="index">
                <h4>{{ column.title }}</h4>
                <ul><li v-for="(link, i) in column.links || []" :key="i"><a :href="link.link || '#'" @click="go($event, link.link)">{{ link.label }}</a></li></ul>
            </div>
            <div v-if="p.showContact">
                <h4>যোগাযোগ</h4>
                <ul class="lp-footer-contact">
                    <li v-if="store.phone_one"><Phone :size="16" /><a :href="`tel:${store.phone_one}`">{{ store.phone_one }}</a></li>
                    <li v-if="store.email_one"><Mail :size="16" /><a :href="`mailto:${store.email_one}`">{{ store.email_one }}</a></li>
                    <li v-if="store.address"><MapPin :size="16" /><span>{{ store.address }}</span></li>
                </ul>
            </div>
        </div>
        <div class="lp-footer-bottom"><span>{{ p.copyright || store.copyright || `© ${year} ${store.company_name || ""}` }}</span></div>
    </footer>
</template>
