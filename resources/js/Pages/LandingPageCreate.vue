<script setup>
import { computed, ref, watch } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ArrowLeft, Check, Eye, FilePlus2, Search } from "@lucide/vue";
import AdminLayout from "../Components/AdminLayout.vue";
import LandingTemplateGallery from "../Components/LandingTemplateGallery.vue";

const props = defineProps({ templates: Array, categories: Object, products: Array, selectedTemplate: Number });
const form = useForm({ title: "", slug: "", product_id: null, template_id: props.selectedTemplate || null });
const slugTouched = ref(false);
const category = ref("");
const productSearch = ref("");
const productList = ref(props.products || []);
const slugify = (text) => String(text || "").toLowerCase().normalize("NFKD").replace(/[^\w\s-]/g, "").trim().replace(/[\s_]+/g, "-").replace(/-+/g, "-").slice(0, 150);
watch(() => form.title, (title) => { if (!slugTouched.value) form.slug = slugify(title); });

const filtered = computed(() => props.templates.filter((t) => !category.value || t.category === category.value));
const usedCategories = computed(() => [...new Set(props.templates.map((t) => t.category))]);
let timer;
watch(productSearch, (term) => {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        const response = await fetch(`/admin/landing-pages/products?search=${encodeURIComponent(term)}`, { headers: { Accept: "application/json" }, credentials: "same-origin" });
        if (response.ok) productList.value = await response.json();
    }, 250);
});
const origin = window.location.origin;
const titleInput = ref(null);
function choose(template) {
    form.template_id = template.id;
    if (!form.title) form.title = template.name;
    window.scrollTo({ top: 0, behavior: "smooth" });
}
</script>

<template>
    <Head title="Create landing page" />
    <AdminLayout title="Create landing page">
        <div class="page-heading">
            <div>
                <Link href="/admin/landing-pages" class="lpc-back"><ArrowLeft :size="16" /> All landing pages</Link>
                <h1>Create a landing page</h1>
                <p>Name it, pick the product it sells (optional) and choose a starting design.</p>
            </div>
        </div>
        <form class="lpc" @submit.prevent="form.post('/admin/landing-pages')">
            <section class="panel lpc-details">
                <label class="lpc-field">
                    <span>Page name *</span>
                    <input v-model="form.title" required maxlength="200" placeholder="e.g. Summer Sale" autofocus />
                    <small v-if="form.errors.title" class="lpc-error">{{ form.errors.title }}</small>
                </label>
                <label class="lpc-field">
                    <span>URL</span>
                    <div class="lpc-slug"><em>{{ origin }}/pages/</em><input v-model="form.slug" maxlength="160" placeholder="summer-sale" @input="slugTouched = true; form.slug = slugify(form.slug)" /></div>
                    <small v-if="form.errors.slug" class="lpc-error">{{ form.errors.slug }}</small>
                </label>
                <div class="lpc-field">
                    <span>Product (for product landing pages)</span>
                    <label class="lpc-search"><Search :size="15" /><input v-model="productSearch" type="search" placeholder="Search products by name or SKU" /></label>
                    <div class="lpc-products">
                        <button type="button" :class="{ active: !form.product_id }" @click="form.product_id = null">No product</button>
                        <button v-for="product in productList" :key="product.id" type="button" :class="{ active: form.product_id === product.id }" @click="form.product_id = product.id">
                            <img v-if="product.image" :src="product.image" alt="" />
                            <span>{{ product.name }}<small>৳{{ product.price }}{{ product.available ? "" : " · hidden" }}</small></span>
                        </button>
                    </div>
                </div>
                <button class="btn primary lpc-submit" :disabled="form.processing || !form.title"><FilePlus2 :size="18" />{{ form.processing ? "Creating…" : "Create & open builder" }}</button>
            </section>

            <section class="panel lpc-templates">
                <div class="lpc-temp-head"><h3>Start with a ready-made design</h3><small>{{ templates.length }} professional templates · all fully editable</small></div>
                <LandingTemplateGallery :templates="templates" :categories="categories" :selected-id="form.template_id" action-label="Use this template" @use="choose">
                    <template #first>
                        <button type="button" :class="['lpc-card', 'blank', { active: !form.template_id }]" @click="form.template_id = null">
                            <div class="lpc-thumb"><FilePlus2 :size="34" /></div>
                            <strong>Blank page</strong><small>Start from an empty canvas</small>
                            <Check v-if="!form.template_id" class="lpc-check" :size="18" />
                        </button>
                    </template>
                </LandingTemplateGallery>
            </section>
        </form>
    </AdminLayout>
</template>

<style scoped>
.lpc-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 8px; color: #16745b; font-size: 13px; font-weight: 600; text-decoration: none; }
.lpc { display: grid; grid-template-columns: minmax(300px, 380px) 1fr; gap: 20px; align-items: start; }
@media (max-width: 1100px) { .lpc { grid-template-columns: 1fr; } }
.lpc-details { display: grid; gap: 18px; padding: 22px; position: sticky; top: 16px; }
.lpc-field { display: grid; gap: 7px; }
.lpc-field > span { font-size: 13px; font-weight: 700; color: #0f172a; }
.lpc-field input { height: 42px; border: 1px solid #d1d5db; border-radius: 10px; padding: 0 12px; font-size: 14px; }
.lpc-slug { display: flex; align-items: center; border: 1px solid #d1d5db; border-radius: 10px; overflow: hidden; }
.lpc-slug em { padding: 0 6px 0 10px; color: #94a3b8; font-size: 12px; font-style: normal; white-space: nowrap; max-width: 55%; overflow: hidden; text-overflow: ellipsis; }
.lpc-slug input { flex: 1; min-width: 0; border: 0 !important; padding-left: 0 !important; }
.lpc-search { display: flex; align-items: center; gap: 8px; border: 1px solid #d1d5db; border-radius: 10px; padding: 0 10px; color: #94a3b8; }
.lpc-search input { flex: 1; border: 0; height: 38px; outline: none; }
.lpc-products { display: grid; max-height: 240px; overflow-y: auto; gap: 4px; }
.lpc-products button { display: flex; align-items: center; gap: 10px; border: 1px solid transparent; border-radius: 9px; background: #f8fafc; padding: 7px 10px; text-align: left; font-size: 13px; color: #0f172a; cursor: pointer; }
.lpc-products button.active { border-color: #16745b; background: #ecfdf5; }
.lpc-products img { width: 34px; height: 34px; border-radius: 6px; object-fit: cover; }
.lpc-products small { display: block; color: #64748b; font-size: 11px; }
.lpc-submit { justify-content: center; height: 46px; }
.lpc-error { color: #b42318; font-size: 12px; }
.lpc-templates { padding: 20px; }
.lpc-temp-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
.lpc-temp-head h3 { margin: 0; }
.lpc-temp-head select { height: 38px; border: 1px solid #d1d5db; border-radius: 10px; padding: 0 10px; }
.lpc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px; }
.lpc-card { position: relative; display: grid; gap: 4px; border: 2px solid #e5e7eb; border-radius: 14px; background: #fff; padding: 10px; text-align: left; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
.lpc-card:hover { box-shadow: 0 8px 24px rgba(15,23,42,.08); }
.lpc-card.active { border-color: #16745b; }
.lpc-card strong { font-size: 14px; color: #0f172a; }
.lpc-card small { color: #64748b; font-size: 12px; }
.lpc-thumb { display: grid; height: 140px; margin-bottom: 6px; place-items: center; border-radius: 10px; background: linear-gradient(135deg, #0f172a, #16745b) center/cover; color: #fff; font-size: 40px; font-weight: 800; }
.lpc-card.blank .lpc-thumb { background: #f1f5f9; color: #94a3b8; }
.lpc-preview { display: inline-flex; align-items: center; gap: 4px; margin-top: 4px; color: #16745b; font-size: 12px; font-weight: 600; text-decoration: none; }
.lpc-check { position: absolute; top: 16px; right: 16px; border-radius: 50%; background: #16745b; color: #fff; padding: 2px; }
</style>
