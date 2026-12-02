<script setup>
// Smart Landing Page Generator: a beginner-friendly wizard on top of the existing builder.
import { computed, onMounted, reactive, ref, watch } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import Swal from "sweetalert2";
import {
    ArrowLeft, ArrowRight, Bot, Boxes, Check, CheckCircle2, CircleAlert, Copy, ExternalLink, Eye, FileStack, LayoutGrid, Loader2,
    Megaphone, Monitor, Package, Pencil, RefreshCw, Rocket, Search, Settings2, Smartphone, Sparkles, Star, Trash2, Wand2, X, XCircle,
} from "@lucide/vue";
import AdminLayout from "../Components/AdminLayout.vue";
import LandingTemplateGallery from "../Components/LandingTemplateGallery.vue";
import { api } from "../LandingBuilder/core/api";

const props = defineProps({ categories: Array, templates: Array, templateCategories: Object, stylePresets: Array, store: Object, ai: Object, canConfigureAi: Boolean, bundles: Array, toggleable: Array });

const steps = ["Page type", "Products", "Template", "Content", "Sections & style", "Review & publish"];
const step = ref(0);
const busy = ref("");
const error = ref("");
const aiStatus = ref({ ...props.ai });
const bundleList = ref([...props.bundles]);

const modes = [
    ["single", "Single product", "One product with all its details and an order form.", Package],
    ["multi", "Multiple products", "Several products, comparison and one order form.", LayoutGrid],
    ["category", "Category page", "Showcase products from one category.", FileStack],
    ["campaign", "Campaign / sale", "Promote offers on selected products.", Megaphone],
    ["bundle", "Bundle / combo", "Sell products together at a combo price.", Boxes],
];
const form = reactive({
    mode: "single", productIds: [], categoryId: null, bundleId: null, templateId: null, title: "", campaign: "",
    style: "", business: { name: "", phone: "", whatsapp: "", email: "", address: "", facebook: "", logo: "" },
    sections: {}, usePI: true, sticky: true, whatsapp: true, stock: true, discountBadge: true, comparison: true,
    offerEnd: "", offerText: "",
    order: { buttonText: "অর্ডার কনফার্ম করুন", showEmail: false, showNote: true, showCoupon: true, showQuantity: true, showVariations: true, payment: "both" },
});
props.toggleable.forEach((role) => { form.sections[role] = true; });
const generationKey = (crypto.randomUUID?.() || String(Date.now()) + Math.random().toString(16).slice(2));

// ---------- step 1: products ----------
const search = ref("");
const category = ref("");
const results = ref([]);
const picked = reactive({});
let timer;
async function loadProducts() {
    const query = new URLSearchParams({ search: search.value, category_id: category.value || (form.mode === "category" ? form.categoryId || "" : "") });
    try { results.value = (await api("GET", `/admin/landing-generator/products?${query}`)).data; } catch (e) { error.value = e.message; }
}
watch([search, category], () => { clearTimeout(timer); timer = setTimeout(loadProducts, 250); });
onMounted(loadProducts);
const multiple = computed(() => form.mode !== "single");
function toggleProduct(product) {
    picked[product.id] = product;
    if (!multiple.value) form.productIds = [product.id];
    else form.productIds = form.productIds.includes(product.id) ? form.productIds.filter((id) => id !== product.id) : [...form.productIds, product.id].slice(0, 12);
}
async function pickCategory() {
    category.value = form.categoryId || "";
    await loadProducts();
    form.productIds = results.value.slice(0, 12).map((p) => p.id);
    results.value.forEach((p) => { picked[p.id] = p; });
}
const money = (v) => "৳" + Number(v || 0).toLocaleString("en-IN");

// bundles
const bundleForm = reactive({ id: null, name: "", description: "", discount_type: "percent", discount_value: 10 });
async function saveBundle() {
    if (form.productIds.length < 2) return Swal.fire("Select at least 2 products for the bundle.");
    busy.value = "bundle";
    try {
        const body = { name: bundleForm.name, description: bundleForm.description, product_ids: form.productIds, discount_type: bundleForm.discount_type, discount_value: Number(bundleForm.discount_value), status: true };
        const res = bundleForm.id ? await api("PUT", `/admin/landing-generator/bundles/${bundleForm.id}`, body) : await api("POST", "/admin/landing-generator/bundles", body);
        const index = bundleList.value.findIndex((b) => b.id === res.bundle.id);
        if (index >= 0) bundleList.value[index] = res.bundle; else bundleList.value.unshift(res.bundle);
        form.bundleId = res.bundle.id;
        Swal.fire({ toast: true, position: "bottom", icon: "success", timer: 2600, showConfirmButton: false, title: `Bundle saved — combo price ${money(res.pricing.price)} (was ${money(res.pricing.original)})` });
    } catch (e) { error.value = e.message; } finally { busy.value = ""; }
}
function useBundle(bundle) {
    form.bundleId = bundle.id;
    form.productIds = bundle.product_ids.map(Number);
    Object.assign(bundleForm, { id: bundle.id, name: bundle.name, description: bundle.description || "", discount_type: bundle.discount_type, discount_value: Number(bundle.discount_value) });
}
async function deleteBundle(bundle) {
    const answer = await Swal.fire({ title: `Delete “${bundle.name}”?`, text: "Pages using it will hide the bundle section.", icon: "warning", showCancelButton: true, confirmButtonColor: "#b42318", confirmButtonText: "Delete" });
    if (!answer.isConfirmed) return;
    await api("DELETE", `/admin/landing-generator/bundles/${bundle.id}`);
    bundleList.value = bundleList.value.filter((b) => b.id !== bundle.id);
    if (form.bundleId === bundle.id) form.bundleId = null;
}

// ---------- step 2/3: prepare (facts, recommendation, data copy) ----------
const prepared = ref(null);
const content = ref(null);
const choice = reactive({ headline: 0, subheadline: 0, cta: 0 });
const include = reactive({ benefits: [], faq: [] });
async function prepare() {
    busy.value = "prepare";
    error.value = "";
    try {
        prepared.value = await api("POST", "/admin/landing-generator/prepare", { mode: form.mode, product_ids: form.productIds, campaign: form.campaign });
        setContent(prepared.value.content);
        form.templateId ||= prepared.value.recommendation.best?.id || null;
        if (!form.title) form.title = form.mode === "single" ? prepared.value.products[0]?.name : (form.campaign || prepared.value.content.headlines[0] || "");
        return true;
    } catch (e) { error.value = e.message; return false; } finally { busy.value = ""; }
}
function setContent(data) {
    content.value = JSON.parse(JSON.stringify(data));
    choice.headline = choice.subheadline = choice.cta = 0;
    include.benefits = (data.benefits || []).map(() => true);
    include.faq = (data.faq || []).map(() => true);
}
const recommendedIds = computed(() => [prepared.value?.recommendation.best?.id, ...(prepared.value?.recommendation.alternatives || []).map((a) => a.id)].filter(Boolean));
const selectedTemplate = computed(() => props.templates.find((t) => t.id === form.templateId));

// AI copy
async function writeWithAi(field = null) {
    if (!aiStatus.value.available) return Swal.fire({ icon: "info", title: "AI is not configured", text: props.canConfigureAi ? "Add a Claude API key in AI settings (top right) to write copy with AI." : "Ask the store owner to add a Claude API key." });
    busy.value = field ? "ai-" + field : "ai";
    error.value = "";
    try {
        const avoid = field ? (Array.isArray(content.value[field]) ? content.value[field] : [content.value[field]]) : [];
        const res = await api("POST", "/admin/landing-generator/content", { mode: form.mode, product_ids: form.productIds, field, avoid: avoid.slice(0, 10), tone: aiTone.value });
        if (field) {
            content.value[field] = res[field];
            if (field === "benefits") include.benefits = (res.benefits || []).map(() => true);
            if (field === "faq") include.faq = (res.faq || []).map(() => true);
            if (["headlines", "subheadlines", "cta"].includes(field)) choice[field === "headlines" ? "headline" : field === "subheadlines" ? "subheadline" : "cta"] = 0;
        } else {
            setContent({ ...content.value, ...res, seo: { ...content.value.seo, ...(res.seo || {}) } });
        }
    } catch (e) { error.value = e.message; } finally { busy.value = ""; }
}
const aiTone = ref("");
function resetToData() { setContent(prepared.value.content); }

// ---------- generate ----------
const page = ref(null);
const quality = ref(null);
async function generate() {
    busy.value = "generate";
    error.value = "";
    const c = content.value;
    const pick = (list, index) => (list?.[index] ? [list[index], ...list.filter((_, i) => i !== index)] : list || []);
    try {
        const res = await api("POST", "/admin/landing-generator/generate", {
            generation_key: generationKey, mode: form.mode, product_ids: form.productIds, category_id: form.categoryId, bundle_id: form.bundleId,
            template_id: form.templateId, title: form.title, style: form.style || null, business: Object.fromEntries(Object.entries(form.business).filter(([, v]) => v)),
            content: {
                headlines: pick(c.headlines, choice.headline), subheadlines: pick(c.subheadlines, choice.subheadline), cta: pick(c.cta, choice.cta),
                benefits: (c.benefits || []).filter((_, i) => include.benefits[i]), highlights: c.highlights, faq: (c.faq || []).filter((_, i) => include.faq[i]),
                promo: c.promo, alt_texts: c.alt_texts, seo: c.seo,
            },
            sections: form.sections, use_product_images: form.usePI, sticky: form.sticky, whatsapp: form.whatsapp, stock_indicator: form.stock, discount_badge: form.discountBadge, comparison: form.comparison,
            offer_end: form.offerEnd ? new Date(form.offerEnd).toISOString() : null, offer_text: form.offerText || null, order: form.order,
            seo: { title: c.seo?.title, description: c.seo?.description },
        });
        page.value = res.page;
        quality.value = res.quality;
        Object.assign(seo, { title: page.value.title, slug: page.value.slug, seoTitle: c.seo?.title || page.value.title, description: c.seo?.description || "", ogImage: prepared.value.products[0]?.images?.[0] || "" });
        step.value = 5;
        loadSlugs();
    } catch (e) { error.value = e.message; } finally { busy.value = ""; }
}

// ---------- review ----------
const device = ref("desktop");
const previewKey = ref(0);
const seo = reactive({ title: "", slug: "", seoTitle: "", description: "", ogImage: "" });
const slugIdeas = ref([]);
async function loadSlugs() {
    try { slugIdeas.value = await api("POST", "/admin/landing-generator/slugs", { title: form.title, extra: prepared.value?.products[0]?.category || "" }); } catch { slugIdeas.value = []; }
}
async function saveSeo() {
    busy.value = "seo";
    error.value = "";
    try {
        const res = await api("PUT", `/admin/landing-generator/pages/${page.value.id}/seo`, { title: seo.title, slug: seo.slug, seo: { title: seo.seoTitle, description: seo.description, ogImage: seo.ogImage, ogTitle: seo.seoTitle, ogDescription: seo.description } });
        page.value = res.page;
        quality.value = res.quality;
        previewKey.value++;
        return true;
    } catch (e) { error.value = e.message; return false; } finally { busy.value = ""; }
}
async function refreshQuality() { quality.value = await api("GET", `/admin/landing-generator/pages/${page.value.id}/quality`); }
async function publish() {
    if (!(await saveSeo())) return;
    if (quality.value.score < 100) {
        const failed = quality.value.checks.filter((c) => !c.passed).map((c) => "• " + c.label).join("<br>");
        const answer = await Swal.fire({ title: "Publish with open items?", html: failed, icon: "question", showCancelButton: true, confirmButtonText: "Publish anyway", confirmButtonColor: "#16745b" });
        if (!answer.isConfirmed) return;
    }
    busy.value = "publish";
    try {
        const res = await api("POST", `/admin/landing-pages/${page.value.id}/publish`);
        page.value = res.page;
        Swal.fire({ icon: "success", title: "Published!", html: `Your page is live:<br><a href="${page.value.url}" target="_blank">${page.value.url}</a>` });
    } catch (e) { error.value = e.message; } finally { busy.value = ""; }
}
async function unpublish() {
    const res = await api("POST", `/admin/landing-pages/${page.value.id}/unpublish`);
    page.value = res.page;
}
async function duplicate() {
    const res = await api("POST", `/admin/landing-pages/${page.value.id}/duplicate`);
    window.location.assign(`/admin/landing-pages/${res.id}/edit`);
}
async function copyUrl() {
    try { await navigator.clipboard.writeText(page.value.url); Swal.fire({ toast: true, position: "bottom", icon: "success", title: "Link copied", timer: 1800, showConfirmButton: false }); } catch { window.prompt("Copy the link", page.value.url); }
}
function restart() { window.location.assign("/admin/landing-generator"); }

// ---------- AI settings ----------
const aiOpen = ref(false);
const aiForm = reactive({ api_key: "", enabled: aiStatus.value.enabled });
async function saveAi(remove = false) {
    busy.value = "ai-settings";
    try {
        const res = await api("PUT", "/admin/landing-generator/ai-settings", { api_key: aiForm.api_key || null, enabled: aiForm.enabled, remove });
        aiStatus.value = res.ai;
        aiForm.api_key = "";
        Swal.fire({ toast: true, position: "bottom", icon: "success", title: res.message, timer: 2200, showConfirmButton: false });
    } catch (e) { Swal.fire({ icon: "error", text: e.message }); } finally { busy.value = ""; }
}
async function testAi() {
    busy.value = "ai-test";
    try { const res = await api("POST", "/admin/landing-generator/ai-test"); Swal.fire({ icon: "success", text: res.message }); } catch (e) { Swal.fire({ icon: "error", text: e.message }); } finally { busy.value = ""; }
}

// ---------- navigation ----------
const canNext = computed(() => {
    if (step.value === 0) return !!form.mode;
    if (step.value === 1) return form.mode === "bundle" ? !!form.bundleId && form.productIds.length >= 2 : form.mode === "single" ? form.productIds.length === 1 : form.productIds.length >= (form.mode === "category" ? 1 : 2);
    if (step.value === 2) return !!form.templateId;
    if (step.value === 3) return !!content.value && !!form.title;
    return true;
});
async function next() {
    error.value = "";
    if (step.value === 1 && !(await prepare())) return;
    if (step.value === 4) return generate();
    step.value++;
}
const sectionLabels = { announcement: "Announcement bar", hero: "Hero", showcase: "Product showcase", story: "Story / benefits rows", features: "Benefits & features", gallery: "Product gallery", specs: "Specifications", details: "Description & specs tabs", comparison: "Comparison", testimonials: "Customer reviews", faq: "FAQ", trust: "Delivery & trust badges", offer: "Special offer", products: "More store products", bundle: "Bundle offer", order: "Order form", newsletter: "Newsletter", sticky: "Sticky order & WhatsApp", footer: "Footer" };
const previewUrl = computed(() => (page.value ? `/admin/landing-pages/${page.value.id}/preview?v=${previewKey.value}` : ""));
</script>

<template>
    <Head title="Smart landing page generator" />
    <AdminLayout title="Smart generator">
        <div class="page-heading">
            <div>
                <span class="eyebrow">SMART GENERATOR</span>
                <h1>Create a landing page in minutes</h1>
                <p>Pick a product and a template — the page is built from your real product and store data. Edit anything later.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <span :class="['sg-ai', aiStatus.available ? 'on' : 'off']"><Bot :size="15" /> AI {{ aiStatus.available ? "ready" : "not configured" }}</span>
                <button v-if="canConfigureAi" type="button" class="btn secondary" @click="aiOpen = true"><Settings2 :size="16" /> AI settings</button>
            </div>
        </div>

        <ol class="sg-steps">
            <li v-for="(label, index) in steps" :key="label" :class="{ done: index < step, active: index === step }"><span>{{ index < step ? "✓" : index + 1 }}</span>{{ label }}</li>
        </ol>

        <p v-if="error" class="sg-error" role="alert"><CircleAlert :size="16" /> {{ error }} <button type="button" @click="error = ''"><X :size="14" /></button></p>

        <section class="panel sg-panel">
            <!-- STEP 0 -->
            <div v-if="step === 0" class="sg-modes">
                <button v-for="[key, label, text, icon] in modes" :key="key" type="button" :class="['sg-mode', { active: form.mode === key }]" @click="form.mode = key; form.productIds = []">
                    <component :is="icon" :size="26" /><strong>{{ label }}</strong><small>{{ text }}</small>
                </button>
                <label v-if="form.mode === 'campaign'" class="sg-field" style="grid-column:1/-1"><span>Campaign name / theme</span><input v-model="form.campaign" class="sg-input" maxlength="200" placeholder="e.g. ঈদ অফার, Winter sale" /></label>
            </div>

            <!-- STEP 1 -->
            <div v-else-if="step === 1">
                <div v-if="form.mode === 'category'" class="sg-row">
                    <label class="sg-field"><span>Category</span><select v-model="form.categoryId" class="sg-input" @change="pickCategory"><option :value="null">Choose a category</option><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select></label>
                </div>
                <div class="sg-toolbar">
                    <label class="sg-search"><Search :size="16" /><input v-model="search" type="search" placeholder="Search products by name or SKU" /></label>
                    <select v-model="category" class="sg-input" style="max-width:240px"><option value="">All categories</option><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select>
                    <span class="sg-muted">{{ multiple ? `${form.productIds.length} selected` : form.productIds.length ? "1 selected" : "Select one product" }}</span>
                </div>
                <div class="sg-products">
                    <button v-for="product in results" :key="product.id" type="button" :class="['sg-product', { active: form.productIds.includes(product.id) }]" @click="toggleProduct(product)">
                        <img v-if="product.image" :src="product.image" alt="" loading="lazy" /><span v-else class="sg-noimg"><Package :size="26" /></span>
                        <strong>{{ product.name }}</strong>
                        <small>{{ product.category || "—" }}</small>
                        <span class="sg-price">{{ money(product.price) }} <del v-if="product.regular_price > product.price">{{ money(product.regular_price) }}</del></span>
                        <span class="sg-meta">{{ product.stock > 0 ? `Stock ${product.stock}` : "Out of stock" }}{{ product.variants ? ` · ${product.variants} options` : "" }}</span>
                        <Check v-if="form.productIds.includes(product.id)" class="sg-tick" :size="18" />
                    </button>
                    <p v-if="!results.length" class="sg-muted">No products found.</p>
                </div>

                <div v-if="form.mode === 'bundle'" class="sg-bundles">
                    <h3><Boxes :size="18" /> Bundle</h3>
                    <div v-if="bundleList.length" class="sg-bundle-list">
                        <div v-for="b in bundleList" :key="b.id" :class="['sg-bundle', { active: form.bundleId === b.id }]">
                            <button type="button" @click="useBundle(b)"><strong>{{ b.name }}</strong><small>{{ b.product_ids.length }} products · {{ b.discount_type === "percent" ? Number(b.discount_value) + "%" : money(b.discount_value) }} off</small></button>
                            <button type="button" class="sg-icon" title="Delete" @click="deleteBundle(b)"><Trash2 :size="14" /></button>
                        </div>
                    </div>
                    <div class="sg-grid3">
                        <label class="sg-field"><span>Bundle name</span><input v-model="bundleForm.name" class="sg-input" placeholder="সোফা + সেন্টার টেবিল কম্বো" /></label>
                        <label class="sg-field"><span>Discount type</span><select v-model="bundleForm.discount_type" class="sg-input"><option value="percent">Percent %</option><option value="fixed">Fixed amount ৳</option></select></label>
                        <label class="sg-field"><span>Discount</span><input v-model.number="bundleForm.discount_value" type="number" min="0" class="sg-input" /></label>
                    </div>
                    <label class="sg-field"><span>Description (optional)</span><input v-model="bundleForm.description" class="sg-input" maxlength="1000" /></label>
                    <button type="button" class="btn primary" :disabled="busy === 'bundle' || !bundleForm.name || form.productIds.length < 2" @click="saveBundle">{{ bundleForm.id ? "Update bundle with selected products" : "Create bundle from selected products" }}</button>
                    <p class="sg-muted">Bundle prices are calculated from current product prices, and the discount is applied by the server at checkout only when every bundle product is ordered.</p>
                </div>
            </div>

            <!-- STEP 2 -->
            <div v-else-if="step === 2 && prepared">
                <div v-if="prepared.recommendation.best" class="sg-reco">
                    <div class="sg-reco-best" :style="{ backgroundImage: `url(${prepared.recommendation.best.thumbnail})` }">
                        <span><Star :size="14" /> Best match</span>
                    </div>
                    <div>
                        <small class="sg-muted">RECOMMENDED FOR {{ prepared.products[0]?.name }}</small>
                        <h2>{{ prepared.recommendation.best.name }}</h2>
                        <p>{{ prepared.recommendation.best.reason }} · Design style: <b>{{ prepared.recommendation.best.style }}</b></p>
                        <div class="sg-alts" v-if="prepared.recommendation.alternatives.length">
                            <span class="sg-muted">Alternatives:</span>
                            <button v-for="alt in prepared.recommendation.alternatives" :key="alt.id" type="button" :class="{ active: form.templateId === alt.id }" @click="form.templateId = alt.id">{{ alt.name }}</button>
                        </div>
                        <button type="button" class="btn primary" @click="form.templateId = prepared.recommendation.best.id"><Check :size="16" /> {{ form.templateId === prepared.recommendation.best.id ? "Selected" : "Use best match" }}</button>
                    </div>
                </div>
                <h3 class="sg-h3">Or choose any template <small v-if="selectedTemplate">· Selected: {{ selectedTemplate.name }}</small></h3>
                <LandingTemplateGallery :templates="templates" :categories="templateCategories" :selected-id="form.templateId" :preview-product="form.productIds[0] || null" action-label="Select" @use="(t) => (form.templateId = t.id)" />
                <p class="sg-muted">Tip: “Preview” shows the template with a real store product.</p>
            </div>

            <!-- STEP 3 -->
            <div v-else-if="step === 3 && content">
                <div class="sg-two">
                    <div>
                        <h3 class="sg-h3">Product data <small>(from your store — read only)</small></h3>
                        <div v-for="p in prepared.products" :key="p.id" class="sg-facts">
                            <div class="sg-thumbs"><img v-for="(src, i) in p.images.slice(0, 6)" :key="src" :src="src" :alt="content.alt_texts?.[i] || p.name" /><span v-if="!p.images.length" class="sg-muted">No images — add them in Products.</span></div>
                            <strong>{{ p.name }}</strong>
                            <table>
                                <tr><th>Price</th><td>{{ money(p.price) }} <template v-if="p.discount_percent">(regular {{ money(p.regular_price) }}, {{ p.discount_percent }}% off)</template></td></tr>
                                <tr><th>Category</th><td>{{ [p.category, p.subcategory].filter(Boolean).join(" › ") || "—" }}</td></tr>
                                <tr><th>SKU</th><td>{{ p.sku || "—" }}</td></tr>
                                <tr><th>Stock</th><td>{{ p.stock }}</td></tr>
                                <tr><th>Options</th><td>{{ p.variants.map((v) => v.label).filter(Boolean).join(", ") || "—" }}</td></tr>
                            </table>
                            <a class="sg-link" :href="`/admin/products/${p.id}/edit`" target="_blank">Edit product details <ExternalLink :size="12" /></a>
                        </div>
                        <h3 class="sg-h3">Business information</h3>
                        <p class="sg-muted">From your store settings — change only if this page needs different details.</p>
                        <div class="sg-grid2">
                            <label class="sg-field"><span>Business name</span><input v-model="form.business.name" class="sg-input" :placeholder="store.name" /></label>
                            <label class="sg-field"><span>Phone</span><input v-model="form.business.phone" class="sg-input" :placeholder="store.phone || 'Not set'" /></label>
                            <label class="sg-field"><span>WhatsApp</span><input v-model="form.business.whatsapp" class="sg-input" :placeholder="store.whatsapp || 'Not set'" /></label>
                            <label class="sg-field"><span>Facebook page</span><input v-model="form.business.facebook" class="sg-input" :placeholder="store.facebook || 'Not set'" /></label>
                        </div>
                        <label class="sg-field"><span>Address</span><input v-model="form.business.address" class="sg-input" :placeholder="store.address || 'Not set'" /></label>
                        <p class="sg-muted">Delivery: Dhaka {{ money(store.shipping_inside_dhaka) }}, outside {{ money(store.shipping_outside_dhaka) }} · Cash on delivery{{ store.online_payment ? " · Online payment" : "" }}</p>
                    </div>

                    <div>
                        <div class="sg-content-head">
                            <h3 class="sg-h3">Page copy <small :class="['sg-source', content.source]">{{ content.source === "ai" ? "Written by AI from your data" : "Built from your product data" }}</small></h3>
                            <div class="sg-actions">
                                <button type="button" class="btn primary" :disabled="!!busy" @click="writeWithAi()"><Loader2 v-if="busy === 'ai'" :size="16" class="spin" /><Wand2 v-else :size="16" /> {{ content.source === "ai" ? "Generate again" : "Write with AI" }}</button>
                                <button v-if="content.source === 'ai'" type="button" class="btn secondary" @click="resetToData">Use data-only copy</button>
                            </div>
                        </div>
                        <input v-if="aiStatus.available" v-model="aiTone" class="sg-input" maxlength="200" placeholder="Optional tone for AI, e.g. premium and calm, friendly, energetic" style="margin-bottom:12px" />
                        <p class="sg-muted">AI only uses your product and store data. It never adds specifications, warranties, certifications or claims that are not in your data — review every line before publishing.</p>

                        <label class="sg-field"><span>Page name</span><input v-model="form.title" class="sg-input" maxlength="200" /></label>

                        <div v-for="[field, label, key] in [['headlines', 'Headline', 'headline'], ['subheadlines', 'Subheadline', 'subheadline'], ['cta', 'Button text', 'cta']]" :key="field" class="sg-variants">
                            <div class="sg-variants-head"><span>{{ label }} — pick one</span><button type="button" class="sg-mini" :disabled="!!busy" title="Regenerate with AI" @click="writeWithAi(field)"><Loader2 v-if="busy === 'ai-' + field" :size="13" class="spin" /><RefreshCw v-else :size="13" /> Regenerate</button></div>
                            <label v-for="(text, index) in content[field]" :key="index" :class="['sg-option', { active: choice[key] === index }]">
                                <input v-model="choice[key]" type="radio" :value="index" />
                                <input v-model="content[field][index]" class="sg-input" :maxlength="field === 'subheadlines' ? 240 : 140" />
                            </label>
                        </div>

                        <div class="sg-variants">
                            <div class="sg-variants-head"><span>Benefits (from the product description) — untick to reject</span><button type="button" class="sg-mini" :disabled="!!busy" @click="writeWithAi('benefits')"><RefreshCw :size="13" /> Regenerate</button></div>
                            <p v-if="!content.benefits.length" class="sg-muted">The product description has no clear points. Add bullet points to the product description, or use AI — sections that need benefits are skipped otherwise.</p>
                            <div v-for="(b, index) in content.benefits" :key="index" class="sg-item">
                                <input v-model="include.benefits[index]" type="checkbox" :aria-label="`Use benefit ${index + 1}`" />
                                <div><input v-model="b.title" class="sg-input" maxlength="120" /><textarea v-model="b.text" class="sg-input" rows="2" maxlength="400"></textarea></div>
                            </div>
                        </div>

                        <div class="sg-variants">
                            <div class="sg-variants-head"><span>Highlights (one per line)</span><button type="button" class="sg-mini" :disabled="!!busy" @click="writeWithAi('highlights')"><RefreshCw :size="13" /> Regenerate</button></div>
                            <textarea class="sg-input" rows="4" :value="content.highlights.join('\n')" @change="content.highlights = $event.target.value.split('\n').map((l) => l.trim()).filter(Boolean)"></textarea>
                        </div>

                        <div class="sg-variants">
                            <div class="sg-variants-head"><span>FAQ — untick to reject</span><button type="button" class="sg-mini" :disabled="!!busy" @click="writeWithAi('faq')"><RefreshCw :size="13" /> Regenerate</button></div>
                            <div v-for="(f, index) in content.faq" :key="index" class="sg-item">
                                <input v-model="include.faq[index]" type="checkbox" :aria-label="`Use question ${index + 1}`" />
                                <div><input v-model="f.q" class="sg-input" maxlength="200" /><textarea v-model="f.a" class="sg-input" rows="2" maxlength="800"></textarea></div>
                            </div>
                            <button type="button" class="sg-mini" @click="content.faq.push({ q: '', a: '' }); include.faq.push(true)">+ Add question</button>
                        </div>

                        <div class="sg-variants">
                            <div class="sg-variants-head"><span>SEO</span><button type="button" class="sg-mini" :disabled="!!busy" @click="writeWithAi('seo')"><RefreshCw :size="13" /> Regenerate</button></div>
                            <input v-model="content.seo.title" class="sg-input" maxlength="200" placeholder="SEO title" />
                            <textarea v-model="content.seo.description" class="sg-input" rows="2" maxlength="300" placeholder="Meta description (50–160 characters)"></textarea>
                            <small class="sg-muted">{{ (content.seo.description || "").length }} / 160</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 4 -->
            <div v-else-if="step === 4" class="sg-two">
                <div>
                    <h3 class="sg-h3">Sections</h3>
                    <p class="sg-muted">Sections without real data (e.g. reviews when the store has none) are skipped automatically.</p>
                    <div class="sg-toggles">
                        <label v-for="role in toggleable.filter((r) => r !== 'bundle' || form.mode === 'bundle').filter((r) => r !== 'comparison' || form.mode !== 'single')" :key="role" class="sg-toggle"><input v-model="form.sections[role]" type="checkbox" /> {{ sectionLabels[role] || role }}</label>
                    </div>
                    <h3 class="sg-h3">Conversion tools</h3>
                    <div class="sg-toggles">
                        <label class="sg-toggle"><input v-model="form.usePI" type="checkbox" /> Use product photos in hero & gallery</label>
                        <label class="sg-toggle"><input v-model="form.sticky" type="checkbox" /> Sticky order button (mobile)</label>
                        <label class="sg-toggle"><input v-model="form.whatsapp" type="checkbox" /> WhatsApp button</label>
                        <label class="sg-toggle"><input v-model="form.stock" type="checkbox" /> Live stock indicator</label>
                        <label class="sg-toggle"><input v-model="form.discountBadge" type="checkbox" /> Discount badge (from real prices)</label>
                        <label v-if="form.mode !== 'single'" class="sg-toggle"><input v-model="form.comparison" type="checkbox" /> Product comparison</label>
                    </div>
                    <div class="sg-grid2">
                        <label class="sg-field"><span>Offer ends at (optional, real end date)</span><input v-model="form.offerEnd" type="datetime-local" class="sg-input" /></label>
                        <label class="sg-field"><span>Offer text (optional)</span><input v-model="form.offerText" class="sg-input" maxlength="200" :placeholder="content?.promo || 'e.g. ঈদ উপলক্ষে বিশেষ মূল্য'" /></label>
                    </div>
                    <small class="sg-muted">A countdown is shown only when you set a real end date. Without an offer or a real discount the offer section is left out.</small>
                    <h3 class="sg-h3">Order form</h3>
                    <div class="sg-grid2">
                        <label class="sg-field"><span>Order button text</span><input v-model="form.order.buttonText" class="sg-input" maxlength="80" /></label>
                        <label class="sg-field"><span>Payment</span><select v-model="form.order.payment" class="sg-input"><option value="both">Cash on delivery + online{{ store.online_payment ? "" : " (online not set up)" }}</option><option value="cod">Cash on delivery only</option></select></label>
                    </div>
                    <div class="sg-toggles">
                        <label class="sg-toggle"><input v-model="form.order.showQuantity" type="checkbox" /> Quantity</label>
                        <label class="sg-toggle"><input v-model="form.order.showVariations" type="checkbox" /> Variation choice</label>
                        <label class="sg-toggle"><input v-model="form.order.showEmail" type="checkbox" /> Email field</label>
                        <label class="sg-toggle"><input v-model="form.order.showNote" type="checkbox" /> Order note</label>
                        <label class="sg-toggle"><input v-model="form.order.showCoupon" type="checkbox" /> Coupon code</label>
                    </div>
                </div>
                <div>
                    <h3 class="sg-h3">Design style</h3>
                    <p class="sg-muted">Changes colours, fonts and buttons only — layout and content stay the same.</p>
                    <div class="sg-styles">
                        <button type="button" :class="['sg-style', { active: !form.style }]" @click="form.style = ''"><span class="sg-swatches"><i style="background:#ddd"></i><i style="background:#999"></i><i style="background:#555"></i></span><strong>Template default</strong></button>
                        <button v-for="s in stylePresets" :key="s.key" type="button" :class="['sg-style', { active: form.style === s.key }]" @click="form.style = s.key">
                            <span class="sg-swatches"><i :style="{ background: s.colors.primary }"></i><i :style="{ background: s.colors.secondary }"></i><i :style="{ background: s.colors.accent }"></i><i :style="{ background: s.colors.surface }"></i></span>
                            <strong>{{ s.name }}</strong><small>{{ s.fonts.heading }}</small>
                        </button>
                    </div>
                </div>
            </div>

            <!-- STEP 5 -->
            <div v-else-if="step === 5 && page" class="sg-review">
                <div class="sg-preview">
                    <div class="sg-preview-bar">
                        <div class="sg-devices"><button type="button" :class="{ active: device === 'desktop' }" @click="device = 'desktop'"><Monitor :size="15" /> Desktop</button><button type="button" :class="{ active: device === 'mobile' }" @click="device = 'mobile'"><Smartphone :size="15" /> Mobile</button></div>
                        <a :href="previewUrl" target="_blank" class="sg-mini"><Eye :size="13" /> Full preview</a>
                    </div>
                    <div class="sg-frame"><iframe :key="previewKey" :src="previewUrl" :class="device" title="Landing page preview"></iframe></div>
                </div>
                <aside class="sg-side">
                    <div class="sg-score">
                        <div :class="['sg-ring', quality.score >= 90 ? 'good' : quality.score >= 70 ? 'ok' : 'low']"><b>{{ quality.score }}%</b><small>ready</small></div>
                        <div><strong>Publish readiness</strong><small>{{ quality.passed }} of {{ quality.total }} checks passed. This checks completeness — it does not predict sales or rankings.</small></div>
                    </div>
                    <ul class="sg-checks">
                        <li v-for="c in quality.checks" :key="c.key" :class="{ ok: c.passed }"><CheckCircle2 v-if="c.passed" :size="16" /><XCircle v-else :size="16" /><div><strong>{{ c.label }}</strong><small>{{ c.detail }}</small></div></li>
                    </ul>
                    <button type="button" class="sg-mini" @click="refreshQuality"><RefreshCw :size="13" /> Re-check</button>

                    <h3 class="sg-h3">SEO & URL</h3>
                    <label class="sg-field"><span>Page name</span><input v-model="seo.title" class="sg-input" /></label>
                    <label class="sg-field"><span>URL</span><div class="sg-slug"><em>/pages/</em><input v-model="seo.slug" class="sg-input" /></div></label>
                    <div class="sg-alts" v-if="slugIdeas.length"><button v-for="idea in slugIdeas" :key="idea.slug" type="button" :disabled="!idea.available && idea.slug !== page.slug" @click="seo.slug = idea.slug">{{ idea.slug }}{{ idea.available || idea.slug === page.slug ? "" : " (taken)" }}</button></div>
                    <label class="sg-field"><span>SEO title</span><input v-model="seo.seoTitle" class="sg-input" maxlength="200" /></label>
                    <label class="sg-field"><span>Meta description <small>{{ seo.description.length }}/160</small></span><textarea v-model="seo.description" class="sg-input" rows="3" maxlength="500"></textarea></label>
                    <div class="sg-field"><span>Share image</span><div class="sg-thumbs pick"><button v-for="src in prepared.products.flatMap((p) => p.images).slice(0, 8)" :key="src" type="button" :class="{ active: seo.ogImage === src }" @click="seo.ogImage = src"><img :src="src" alt="" /></button></div></div>
                    <button type="button" class="btn secondary" :disabled="!!busy" @click="saveSeo">Save SEO</button>

                    <div class="sg-publish">
                        <template v-if="page.live">
                            <p class="sg-live"><CheckCircle2 :size="16" /> Live at <a :href="page.url" target="_blank">{{ page.url }}</a></p>
                            <div class="sg-actions"><button type="button" class="btn secondary" @click="copyUrl"><Copy :size="15" /> Copy link</button><button type="button" class="btn primary" :disabled="!!busy" @click="publish"><Rocket :size="15" /> Republish</button><button type="button" class="btn secondary" @click="unpublish">Unpublish</button></div>
                        </template>
                        <button v-else type="button" class="btn primary sg-big" :disabled="!!busy" @click="publish"><Loader2 v-if="busy === 'publish'" :size="16" class="spin" /><Rocket v-else :size="16" /> Publish page</button>
                        <div class="sg-actions">
                            <Link :href="`/admin/landing-pages/${page.id}/edit?quick=1`" class="btn secondary"><Wand2 :size="15" /> Quick customize</Link>
                            <Link :href="`/admin/landing-pages/${page.id}/edit`" class="btn secondary"><Pencil :size="15" /> Advanced editor</Link>
                            <button type="button" class="btn secondary" @click="duplicate"><Copy :size="15" /> Duplicate</button>
                            <button type="button" class="btn secondary" @click="restart"><Sparkles :size="15" /> New page</button>
                        </div>
                    </div>
                </aside>
            </div>

            <div v-if="step < 5" class="sg-nav">
                <button type="button" class="btn secondary" :disabled="step === 0 || !!busy" @click="step--"><ArrowLeft :size="16" /> Back</button>
                <button type="button" class="btn primary" :disabled="!canNext || !!busy" @click="next">
                    <Loader2 v-if="busy === 'prepare' || busy === 'generate'" :size="16" class="spin" />
                    <template v-if="step === 4"><Sparkles :size="16" /> Generate landing page</template>
                    <template v-else>Continue <ArrowRight :size="16" /></template>
                </button>
            </div>
        </section>

        <div v-if="aiOpen" class="sg-modal" @click.self="aiOpen = false">
            <div class="sg-modal-box">
                <h3><Bot :size="18" /> AI settings (Claude API)</h3>
                <p class="sg-muted">Status: <b>{{ aiStatus.available ? "Ready" : aiStatus.configured ? "Disabled" : "No API key" }}</b>{{ aiStatus.source === "environment" ? " · key from server environment" : "" }} · Model: {{ aiStatus.model }}</p>
                <p class="sg-muted">The key is stored encrypted on the server and is never sent to the browser. AI is optional — the generator works without it using your product data.</p>
                <label class="sg-field"><span>Claude API key</span><input v-model="aiForm.api_key" type="password" class="sg-input" autocomplete="off" :placeholder="aiStatus.configured ? 'Key saved — enter a new one to replace it' : 'sk-ant-…'" /></label>
                <label class="sg-toggle"><input v-model="aiForm.enabled" type="checkbox" /> Enable AI features</label>
                <div class="sg-actions">
                    <button type="button" class="btn primary" :disabled="!!busy" @click="saveAi(false)">Save</button>
                    <button type="button" class="btn secondary" :disabled="!!busy || !aiStatus.available" @click="testAi"><Loader2 v-if="busy === 'ai-test'" :size="15" class="spin" /> Test connection</button>
                    <button v-if="aiStatus.source === 'settings'" type="button" class="btn secondary" @click="saveAi(true)">Remove key</button>
                    <button type="button" class="btn secondary" @click="aiOpen = false">Close</button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>
.spin { animation: sgspin 1s linear infinite; }
@keyframes sgspin { to { transform: rotate(360deg); } }
.sg-ai { display: inline-flex; align-items: center; gap: 6px; border-radius: 99px; padding: 6px 12px; font-size: 12.5px; font-weight: 700; }
.sg-ai.on { background: #dcfce7; color: #15803d; }
.sg-ai.off { background: #f1f5f9; color: #64748b; }
.sg-steps { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 16px; padding: 0; list-style: none; }
.sg-steps li { display: flex; align-items: center; gap: 8px; border-radius: 99px; background: #f1f5f9; padding: 7px 14px 7px 7px; color: #64748b; font-size: 13px; font-weight: 600; }
.sg-steps li span { display: grid; width: 24px; height: 24px; place-items: center; border-radius: 50%; background: #fff; font-size: 12px; }
.sg-steps li.active { background: #16745b; color: #fff; }
.sg-steps li.active span { color: #16745b; }
.sg-steps li.done { background: #dcfce7; color: #15803d; }
.sg-error { display: flex; align-items: center; gap: 8px; border-radius: 10px; background: #fef2f2; padding: 10px 14px; color: #b91c1c; font-weight: 600; }
.sg-error button { margin-left: auto; border: 0; background: none; color: inherit; cursor: pointer; }
.sg-panel { padding: 22px; }
.sg-modes { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 14px; }
.sg-mode { display: grid; justify-items: start; gap: 8px; border: 2px solid #e5e7eb; border-radius: 16px; background: #fff; padding: 20px; text-align: left; color: #334155; cursor: pointer; }
.sg-mode strong { color: #0f172a; font-size: 15px; }
.sg-mode small { color: #64748b; line-height: 1.45; }
.sg-mode.active { border-color: #16745b; background: #f0fdf9; color: #16745b; }
.sg-field { display: grid; gap: 6px; margin-bottom: 12px; }
.sg-field > span { color: #334155; font-size: 13px; font-weight: 700; }
.sg-input { width: 100%; min-height: 40px; border: 1px solid #d1d5db; border-radius: 10px; background: #fff; padding: 8px 12px; font: inherit; font-size: 14px; }
textarea.sg-input { resize: vertical; }
.sg-muted { color: #64748b; font-size: 12.5px; }
.sg-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 14px; }
.sg-search { display: flex; flex: 1; min-width: 240px; align-items: center; gap: 8px; height: 42px; border: 1px solid #d1d5db; border-radius: 12px; padding: 0 12px; color: #94a3b8; }
.sg-search input { flex: 1; border: 0; outline: none; }
.sg-products { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 12px; max-height: 560px; overflow-y: auto; padding: 2px; }
.sg-product { position: relative; display: grid; gap: 4px; border: 2px solid #e5e7eb; border-radius: 14px; background: #fff; padding: 10px; text-align: left; cursor: pointer; }
.sg-product img, .sg-noimg { width: 100%; aspect-ratio: 1; border-radius: 10px; object-fit: cover; background: #f1f5f9; }
.sg-noimg { display: grid; place-items: center; color: #94a3b8; }
.sg-product strong { color: #0f172a; font-size: 13.5px; line-height: 1.3; }
.sg-product small, .sg-meta { color: #64748b; font-size: 12px; }
.sg-price { color: #16745b; font-weight: 800; }
.sg-price del { color: #94a3b8; font-weight: 500; }
.sg-product.active { border-color: #16745b; box-shadow: 0 0 0 3px rgba(22, 116, 91, .12); }
.sg-tick { position: absolute; top: 14px; right: 14px; border-radius: 50%; background: #16745b; color: #fff; padding: 2px; }
.sg-bundles { display: grid; gap: 10px; margin-top: 20px; border-top: 1px solid #e5e7eb; padding-top: 18px; }
.sg-bundles h3 { display: flex; align-items: center; gap: 6px; margin: 0; }
.sg-bundle-list { display: flex; flex-wrap: wrap; gap: 8px; }
.sg-bundle { display: flex; border: 2px solid #e5e7eb; border-radius: 12px; overflow: hidden; }
.sg-bundle button:first-child { display: grid; border: 0; background: #fff; padding: 8px 12px; text-align: left; cursor: pointer; }
.sg-bundle.active { border-color: #16745b; }
.sg-icon { border: 0; border-left: 1px solid #e5e7eb; background: #fff; padding: 0 10px; color: #b42318; cursor: pointer; }
.sg-grid2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 12px; }
.sg-grid3 { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 0 12px; }
@media (max-width: 760px) { .sg-grid2, .sg-grid3 { grid-template-columns: 1fr; } }
.sg-reco { display: grid; grid-template-columns: 320px 1fr; gap: 22px; align-items: center; margin-bottom: 24px; border-radius: 18px; background: #f0fdf9; padding: 18px; }
@media (max-width: 860px) { .sg-reco { grid-template-columns: 1fr; } }
.sg-reco-best { position: relative; aspect-ratio: 16 / 10; border-radius: 14px; background: #0f172a center / cover; }
.sg-reco-best span { position: absolute; top: 10px; left: 10px; display: inline-flex; align-items: center; gap: 4px; border-radius: 99px; background: #f59e0b; padding: 4px 10px; font-size: 12px; font-weight: 800; }
.sg-reco h2 { margin: 4px 0; }
.sg-alts { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin: 10px 0 14px; }
.sg-alts button { border: 1px solid #d1d5db; border-radius: 99px; background: #fff; padding: 5px 12px; font-size: 12.5px; cursor: pointer; }
.sg-alts button.active { border-color: #16745b; background: #16745b; color: #fff; }
.sg-alts button:disabled { opacity: .5; cursor: not-allowed; }
.sg-h3 { margin: 18px 0 10px; color: #0f172a; font-size: 16px; }
.sg-h3 small { color: #64748b; font-size: 12px; font-weight: 500; }
.sg-two { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr); gap: 28px; }
@media (max-width: 1100px) { .sg-two { grid-template-columns: 1fr; } }
.sg-facts { display: grid; gap: 8px; margin-bottom: 14px; border: 1px solid #e5e7eb; border-radius: 14px; padding: 14px; }
.sg-facts table { width: 100%; font-size: 13px; }
.sg-facts th { width: 90px; padding: 4px 0; background: none; color: #64748b; font-size: 12px; text-align: left; }
.sg-facts td { padding: 4px 0; border: 0; color: #0f172a; font-size: 13px; }
.sg-thumbs { display: flex; flex-wrap: wrap; gap: 6px; }
.sg-thumbs img { width: 56px; height: 56px; border-radius: 8px; object-fit: cover; }
.sg-thumbs.pick button { border: 2px solid transparent; border-radius: 10px; padding: 0; cursor: pointer; }
.sg-thumbs.pick button.active { border-color: #16745b; }
.sg-link { display: inline-flex; align-items: center; gap: 4px; color: #16745b; font-size: 12.5px; font-weight: 600; }
.sg-content-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
.sg-source { border-radius: 99px; padding: 2px 8px; }
.sg-source.ai { background: #ede9fe; color: #6d28d9 !important; }
.sg-source.data { background: #e0f2fe; color: #0369a1 !important; }
.sg-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.sg-variants { display: grid; gap: 8px; margin-bottom: 16px; border: 1px solid #eef2f7; border-radius: 12px; padding: 12px; }
.sg-variants-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; color: #334155; font-size: 13px; font-weight: 700; }
.sg-option { display: flex; align-items: center; gap: 8px; border-radius: 10px; padding: 2px; }
.sg-option.active .sg-input { border-color: #16745b; background: #f0fdf9; }
.sg-item { display: flex; gap: 10px; align-items: flex-start; }
.sg-item > div { display: grid; flex: 1; gap: 6px; }
.sg-item input[type="checkbox"] { margin-top: 12px; width: 18px; height: 18px; accent-color: #16745b; }
.sg-mini { display: inline-flex; align-items: center; gap: 5px; border: 1px solid #d1d5db; border-radius: 8px; background: #fff; padding: 5px 10px; color: #334155; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; }
.sg-mini:disabled { opacity: .5; }
.sg-toggles { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 8px; margin-bottom: 12px; }
.sg-toggle { display: flex; align-items: center; gap: 8px; border: 1px solid #e5e7eb; border-radius: 10px; padding: 9px 12px; font-size: 13.5px; cursor: pointer; }
.sg-toggle input { width: 17px; height: 17px; accent-color: #16745b; }
.sg-styles { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 10px; }
.sg-style { display: grid; justify-items: start; gap: 6px; border: 2px solid #e5e7eb; border-radius: 14px; background: #fff; padding: 12px; text-align: left; cursor: pointer; }
.sg-style.active { border-color: #16745b; box-shadow: 0 0 0 3px rgba(22, 116, 91, .12); }
.sg-style small { color: #64748b; }
.sg-swatches { display: flex; gap: 4px; }
.sg-swatches i { width: 24px; height: 24px; border-radius: 50%; border: 1px solid rgba(0,0,0,.08); }
.sg-nav { display: flex; justify-content: space-between; gap: 10px; margin-top: 22px; border-top: 1px solid #e5e7eb; padding-top: 16px; }
.sg-review { display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 22px; }
@media (max-width: 1200px) { .sg-review { grid-template-columns: 1fr; } }
.sg-preview { display: flex; flex-direction: column; min-height: 760px; overflow: hidden; border: 1px solid #e5e7eb; border-radius: 16px; background: #e2e8f0; }
.sg-preview-bar { display: flex; align-items: center; justify-content: space-between; gap: 8px; background: #fff; padding: 8px 12px; }
.sg-devices { display: flex; gap: 2px; border-radius: 10px; background: #f1f5f9; padding: 3px; }
.sg-devices button { display: inline-flex; align-items: center; gap: 6px; border: 0; border-radius: 8px; background: none; padding: 6px 12px; color: #475569; font-size: 13px; font-weight: 600; cursor: pointer; }
.sg-devices button.active { background: #fff; color: #0f172a; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
.sg-frame { display: flex; flex: 1; justify-content: center; }
.sg-frame iframe { width: 100%; height: 100%; min-height: 720px; border: 0; background: #fff; }
.sg-frame iframe.mobile { width: 390px; margin: 16px 0; border-radius: 26px; box-shadow: 0 0 0 9px #0f172a; min-height: 700px; }
.sg-side { display: grid; align-content: start; gap: 10px; }
.sg-score { display: flex; align-items: center; gap: 14px; border-radius: 14px; background: #f8fafc; padding: 14px; }
.sg-score strong { display: block; }
.sg-score small { color: #64748b; font-size: 12px; }
.sg-ring { display: grid; width: 74px; height: 74px; flex: 0 0 74px; place-content: center; border-radius: 50%; border: 6px solid; text-align: center; }
.sg-ring b { font-size: 18px; line-height: 1; }
.sg-ring small { font-size: 10px; }
.sg-ring.good { border-color: #16a34a; color: #15803d; }
.sg-ring.ok { border-color: #f59e0b; color: #b45309; }
.sg-ring.low { border-color: #ef4444; color: #b91c1c; }
.sg-checks { display: grid; gap: 6px; margin: 0; padding: 0; list-style: none; }
.sg-checks li { display: flex; gap: 8px; color: #b91c1c; }
.sg-checks li.ok { color: #15803d; }
.sg-checks strong { display: block; color: #0f172a; font-size: 13px; }
.sg-checks small { color: #64748b; font-size: 12px; }
.sg-slug { display: flex; align-items: center; gap: 6px; }
.sg-slug em { color: #94a3b8; font-style: normal; }
.sg-publish { display: grid; gap: 10px; margin-top: 10px; border-top: 1px solid #e5e7eb; padding-top: 14px; }
.sg-big { justify-content: center; height: 48px; font-size: 15px; }
.sg-live { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin: 0; color: #15803d; font-weight: 600; }
.sg-modal { position: fixed; inset: 0; z-index: 300; display: grid; place-items: center; background: rgba(15,23,42,.5); padding: 16px; }
.sg-modal-box { display: grid; gap: 10px; width: min(520px, 100%); border-radius: 16px; background: #fff; padding: 22px; }
.sg-modal-box h3 { display: flex; align-items: center; gap: 8px; margin: 0; }
</style>
