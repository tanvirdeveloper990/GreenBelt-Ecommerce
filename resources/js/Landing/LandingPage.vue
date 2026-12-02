<script setup>
// Public landing page (/pages/{slug}). Lightweight: renderer only, no editor code.
import { onMounted, watch } from "vue";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import PageRenderer from "../LandingBuilder/render/PageRenderer.vue";
import { provideLanding } from "../LandingBuilder/render/context";
import { notify } from "../Storefront/notify";
import { trackPage } from "../Storefront/tracking";

const props = defineProps({
    page: Object, locked: Boolean, preview: Boolean, content: Object, components: Object, catalog: Object,
    design: Object, settings: Object, store: Object, customer: Object,
});
const inertia = usePage();
provideLanding({
    mode: "live", page: props.page, catalog: props.catalog || {}, components: props.components || {}, store: props.store || {}, settings: props.settings || {},
});
const unlock = useForm({ password: "" });

watch(() => inertia.props.flash, (flash) => {
    if (flash?.success) notify(flash.success, "success");
    if (flash?.error) notify(flash.error, "error");
}, { immediate: true, deep: true });

onMounted(() => {
    if (!props.preview) trackPage(inertia);
});
const menu = [["হোম", "/"], ["সব পণ্য", "/categories"], ["অর্ডার ট্র্যাক", "/track-order"], ["যোগাযোগ", "/contact"]];
</script>

<template>
    <Head :title="settings?.seo?.title || page.title" />
    <div v-if="preview" class="lp-preview-bar">Preview — this is how the page looks. Changes are not public until you publish.</div>
    <main v-if="locked" class="lp-locked">
        <form @submit.prevent="unlock.post(`/pages/${page.slug}/unlock`)">
            <h1>🔒 {{ page.title }}</h1>
            <p style="margin:0;color:#64748b">This page is password protected.</p>
            <input v-model="unlock.password" class="lp-input" type="password" placeholder="Password" autocomplete="current-password" required />
            <small v-if="unlock.errors.password" class="lp-error">{{ unlock.errors.password }}</small>
            <button class="lp-btn lp-btn-full" :disabled="unlock.processing">Open page</button>
        </form>
    </main>
    <PageRenderer v-else :root="content.root" :design="design" :settings="settings">
        <template #before>
            <header v-if="settings?.showStoreHeader" class="lp-store-bar">
                <a href="/"><img v-if="store.header_logo" :src="store.header_logo" :alt="store.company_name" /><span v-else>{{ store.company_name }}</span></a>
                <nav><a v-for="[label, link] in menu" :key="link" :href="link">{{ label }}</a></nav>
            </header>
        </template>
        <footer v-if="settings?.showStoreFooter" class="lp-store-foot">
            <nav><a v-for="[label, link] in menu" :key="link" :href="link">{{ label }}</a><a v-for="policy in store.policies || []" :key="policy.slug" :href="`/policies/${policy.slug}`">{{ policy.title }}</a></nav>
            <div>{{ store.copyright || `© ${new Date().getFullYear()} ${store.company_name || ""}` }}</div>
        </footer>
    </PageRenderer>
</template>
