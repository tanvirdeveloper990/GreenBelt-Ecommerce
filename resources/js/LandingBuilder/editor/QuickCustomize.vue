<script setup>
// Quick Customize: fill in business, product, marketing and design details without touching
// the layout. Marketing fields edit the template nodes tagged with props.qk; design fields set
// the page theme (colours / fonts) that the whole template reads through CSS variables.
import { computed, ref } from "vue";
import { ArrowDown, ArrowUp, Briefcase, Crop, ExternalLink, Image as ImageIcon, Megaphone, Package, Palette, ShoppingCart, Wand2, X } from "@lucide/vue";
import ImageCropper from "./ImageCropper.vue";
import MediaPicker from "../../Components/MediaPicker.vue";
import ProductPicker from "./controls/ProductPicker.vue";
import { walk } from "../core/schema";
import { money } from "../render/context";
import { toast, useEditor } from "./useEditor";

const emit = defineEmits(["close"]);
const editor = useEditor();
const { state } = editor;
const tab = ref("business");
const tabs = [["business", "Business", Briefcase], ["product", "Product", Package], ["marketing", "Marketing", Megaphone], ["images", "Images", ImageIcon], ["order", "Order", ShoppingCart], ["design", "Design", Palette]];
const store = editor.store || {};

// ---- business ----
state.settings.business ||= { name: "", logo: "", phone: "", whatsapp: "", email: "", address: "", facebook: "" };
const biz = computed(() => state.settings.business);

// ---- product ----
const product = computed(() => (state.page.product_id ? state.catalog?.products?.[state.page.product_id] : null));
const discount = computed(() => (product.value?.oldPrice > product.value?.price ? Math.round(((product.value.oldPrice - product.value.price) / product.value.oldPrice) * 100) : 0));
const plain = (html) => String(html || "").replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim();

// ---- marketing fields from tagged nodes ----
const FIELDS = {
    headline: ["Main headline", "text"], subheadline: ["Subheadline", "textarea"], ctaPrimary: ["Main button text", "text"],
    ctaSecondary: ["Second button text", "text"], offerText: ["Offer badge text", "text"], offerTitle: ["Offer / discount title", "text"],
    announcement: ["Announcement bar text", "text"], countdown: ["Countdown length (minutes per visitor)", "number"],
    features: ["Product features (one per line)", "lines"], specs: ["Specifications (Name: Value, one per line)", "lines"],
    trust: ["Delivery, warranty & trust info (Title: Text, one per line)", "lines"], orderTitle: ["Order section title", "text"],
    heroImage: ["Hero image", "image"], points: ["Hero highlights (one per line)", "lines"],
};
function tagged() {
    const map = {};
    walk(state.doc.root, (node) => {
        const key = node.props?.qk;
        if (key && FIELDS[key]) (map[key] ||= []).push(node);
    });
    return map;
}
const nodes = computed(() => {
    void state.doc.root;
    return tagged();
});
const fieldKeys = computed(() => Object.keys(FIELDS).filter((key) => nodes.value[key]?.length));

function read(key) {
    const list = nodes.value[key] || [];
    const node = list[0];
    if (!node) return "";
    if (key === "trust") return list.map((n) => `${n.props.title}: ${n.props.text}`).join("\n");
    switch (node.type) {
        case "text": return plain(node.props.html);
        case "image": return node.props.src || "";
        case "section": case "container": return node.style?.desktop?.bgImage || "";
        case "icon-list": return (node.props.items || []).map((item) => item.text).join("\n");
        case "specs": return (node.props.items || []).map((item) => `${item.label}: ${item.value}`).join("\n");
        case "countdown": return node.props.minutes;
        default: return node.props.text ?? "";
    }
}
function apply(node, key, value) {
    const lines = String(value).split("\n").map((line) => line.trim()).filter(Boolean);
    const pair = (line) => {
        const index = line.indexOf(":");
        return index > -1 ? [line.slice(0, index).trim(), line.slice(index + 1).trim()] : [line, ""];
    };
    switch (node.type) {
        case "text": node.props.html = String(value).split(/\n{2,}/).map((part) => `<p>${part.replace(/[<>&]/g, (c) => ({ "<": "&lt;", ">": "&gt;", "&": "&amp;" })[c])}</p>`).join(""); break;
        case "image": node.props.src = value; break;
        case "section": case "container": node.style.desktop = { ...(node.style.desktop || {}), bgImage: value, bgType: "image" }; break;
        case "icon-list": node.props.items = lines.map((text, i) => ({ ...(node.props.items?.[i] || { icon: "check" }), text })); break;
        case "specs": node.props.items = lines.map((line) => { const [label, val] = pair(line); return { label, value: val }; }); break;
        case "countdown": node.props.minutes = Math.max(1, Number(value) || 60); node.props.mode = "evergreen"; break;
        default: node.props.text = value;
    }
}
function write(key, value) {
    const list = nodes.value[key] || [];
    if (key === "trust") {
        String(value).split("\n").map((l) => l.trim()).filter(Boolean).forEach((line, i) => {
            if (!list[i]) return;
            const index = line.indexOf(":");
            list[i].props.title = index > -1 ? line.slice(0, index).trim() : line;
            list[i].props.text = index > -1 ? line.slice(index + 1).trim() : "";
        });
    } else {
        list.forEach((node) => apply(node, key, value));
    }
    editor.commit("Quick customize: " + FIELDS[key][0], { merge: true });
}

function fillFromProduct() {
    const p = product.value;
    if (!p) return;
    const map = tagged();
    if (map.headline) map.headline.forEach((n) => apply(n, "headline", p.name));
    const description = plain(p.description);
    if (map.subheadline && description) map.subheadline.forEach((n) => apply(n, "subheadline", description.length > 220 ? description.slice(0, 217) + "…" : description));
    if (map.heroImage && p.image) map.heroImage.forEach((n) => apply(n, "heroImage", p.image));
    const specs = [["পণ্য", p.name], p.category && ["ক্যাটাগরি", p.category], p.brand && ["ব্র্যান্ড", p.brand], p.sku && ["SKU", p.sku], p.unit && ["ইউনিট", p.unit],
        p.variants?.length && ["অপশন", p.variants.map((v) => v.label).filter(Boolean).join(", ")], ["স্টক", p.stock > 0 ? "স্টকে আছে" : "স্টক শেষ"]].filter(Boolean);
    if (map.specs) map.specs.forEach((n) => apply(n, "specs", specs.map(([a, b]) => `${a}: ${b}`).join("\n")));
    editor.commit("Fill from product");
    toast("Page text filled from the product. Price, images, variations and stock stay live from the store.");
}

// ---- design ----
state.settings.theme ||= { colors: {}, fonts: { heading: "", body: "" }, buttonRadius: "" };
state.settings.theme.colors ||= {};
state.settings.theme.fonts ||= { heading: "", body: "" };
const theme = computed(() => state.settings.theme);
const designColor = (key) => state.design?.colors?.find((c) => c.key === key)?.value || "#000000";
const colorKeys = [["primary", "Primary (buttons, accents)"], ["secondary", "Secondary (dark sections)"], ["accent", "Accent (badges, highlights)"], ["surface", "Light section background"], ["text", "Text"]];
const fonts = ["", "Hind Siliguri", "Noto Serif Bengali", "Noto Sans Bengali", "Anek Bangla", "Baloo Da 2", "Tiro Bangla", "Poppins", "Inter", "Montserrat", "Playfair Display"];
function applyPreset(preset) {
    state.settings.theme = JSON.parse(JSON.stringify(preset.theme));
}

// ---- images: every picture on the page ----
const imageNodes = computed(() => {
    void state.doc.root;
    const list = [];
    walk(state.doc.root, (node) => {
        if (node.type === "image" && node.props?.src) list.push({ node, kind: "image", src: node.props.src });
        if (node.type === "gallery") list.push({ node, kind: "gallery", src: (node.props.images || [])[0] || "" });
        if (node.style?.desktop?.bgImage) list.push({ node, kind: "background", src: node.style.desktop.bgImage });
    });
    return list;
});
const cropping = ref(null);
function setImage(item, url) {
    if (!url) return;
    if (item.kind === "image") item.node.props.src = url;
    else if (item.kind === "background") item.node.style.desktop = { ...item.node.style.desktop, bgImage: url };
    editor.commit("Replace image");
}
function setFocus(item, position) {
    const key = item.kind === "background" ? "bgPosition" : "objectPosition";
    item.node.style.desktop = { ...(item.node.style.desktop || {}), [key]: position };
    editor.commit("Image focal point");
}
function setRatio(item, ratio) {
    item.node.style.desktop = { ...(item.node.style.desktop || {}), aspectRatio: ratio };
    if (!ratio) delete item.node.style.desktop.aspectRatio;
    editor.commit("Image size");
}
function moveGallery(item, index, delta) {
    const list = [...item.node.props.images];
    const target = index + delta;
    if (target < 0 || target >= list.length) return;
    [list[index], list[target]] = [list[target], list[index]];
    item.node.props.images = list;
    editor.commit("Reorder gallery");
}
function setGallery(item, images) {
    item.node.props.images = images;
    editor.commit("Gallery images");
}
const imageLabel = (item) => item.node.name || (item.kind === "background" ? "Background image" : item.kind === "gallery" ? "Gallery" : "Image");

// ---- order form settings ----
const orderNodes = computed(() => {
    void state.doc.root;
    const list = [];
    walk(state.doc.root, (node) => { if (node.type === "order-form") list.push(node); });
    return list;
});
function setOrder(key, value) {
    orderNodes.value.forEach((node) => { node.props[key] = value; });
    editor.commit("Order form: " + key, { merge: true });
}
const orderToggles = [["showQuantity", "Quantity selector"], ["showVariations", "Variation choice"], ["showEmail", "Email field"], ["showNote", "Order note"], ["showCoupon", "Coupon code"]];
const focusPoints = [["top center", "Top"], ["center center", "Center"], ["bottom center", "Bottom"], ["center left", "Left"], ["center right", "Right"]];

function setColor(key, value) {
    theme.value.colors = { ...theme.value.colors, [key]: value };
}
</script>

<template>
    <div class="md-backdrop" @click.self="emit('close')">
        <section class="md qc" role="dialog" aria-modal="true" aria-label="Quick customize">
            <header class="md-head">
                <div><h2><Wand2 :size="18" style="vertical-align:-3px" /> Quick customize</h2><small class="ctl-help">Fill in your details — the template layout stays the same. Fine-tune anything later in the visual editor.</small></div>
                <button type="button" class="md-x" aria-label="Close" @click="emit('close')"><X :size="18" /></button>
            </header>
            <div class="md-layout">
                <nav class="md-nav">
                    <button v-for="[key, label, icon] in tabs" :key="key" type="button" :class="{ active: tab === key }" @click="tab = key"><component :is="icon" :size="15" style="vertical-align:-3px;margin-right:6px" />{{ label }}</button>
                </nav>
                <div class="md-body">
                    <template v-if="tab === 'business'">
                        <p class="ctl-help">Empty fields use your store settings ({{ store.company_name || "Settings" }}). Used by the header, footer, WhatsApp button and contact details.</p>
                        <div class="ctl-grid2">
                            <label class="ctl-row"><span class="ctl-label">Business name</span><input v-model="biz.name" class="ctl-input" :placeholder="store.company_name" /></label>
                            <label class="ctl-row"><span class="ctl-label">Phone number</span><input v-model="biz.phone" class="ctl-input" :placeholder="store.phone_one" /></label>
                            <label class="ctl-row"><span class="ctl-label">WhatsApp number</span><input v-model="biz.whatsapp" class="ctl-input" :placeholder="store.whatsapp || '8801XXXXXXXXX'" /></label>
                            <label class="ctl-row"><span class="ctl-label">Email</span><input v-model="biz.email" class="ctl-input" type="email" :placeholder="store.email_one" /></label>
                            <label class="ctl-row"><span class="ctl-label">Facebook page</span><input v-model="biz.facebook" class="ctl-input" :placeholder="store.facebook || 'https://facebook.com/…'" /></label>
                        </div>
                        <label class="ctl-row"><span class="ctl-label">Address</span><textarea v-model="biz.address" class="ctl-input" rows="2" :placeholder="store.address"></textarea></label>
                        <div class="ctl-row"><span class="ctl-label">Logo</span>
                            <div class="qc-logo"><img v-if="biz.logo || store.header_logo" :src="biz.logo || store.header_logo" alt="" /><MediaPicker v-model="biz.logo" label="Choose logo" /><button v-if="biz.logo" type="button" class="ctl-btn" @click="biz.logo = ''">Use store logo</button></div>
                        </div>
                    </template>

                    <template v-else-if="tab === 'product'">
                        <div class="ctl-row"><span class="ctl-label">Product sold on this page</span><ProductPicker :model-value="state.page.product_id" empty-label="No product selected" @update:model-value="state.page.product_id = $event || null" /></div>
                        <div v-if="product" class="qc-product">
                            <img :src="product.image" alt="" />
                            <div>
                                <strong>{{ product.name }}</strong>
                                <p><b>{{ money(product.price) }}</b> <del v-if="product.oldPrice > product.price">{{ money(product.oldPrice) }}</del> <span v-if="discount" class="qc-off">-{{ discount }}%</span></p>
                                <small>{{ product.stock > 0 ? `${product.stock} in stock` : "Out of stock" }} · {{ product.variants?.length || 0 }} variations · {{ product.images?.length || 0 }} images</small>
                            </div>
                        </div>
                        <p v-else-if="state.page.product_id" class="ctl-help">Loading product…</p>
                        <template v-if="product">
                            <p class="ctl-note">Title, images, regular price, sale price, discount %, description, variations and stock are shown live from your product — every product widget and the order form update automatically. Prices are always checked again on the server at checkout.</p>
                            <div class="md-inline">
                                <button type="button" class="ctl-btn primary" @click="fillFromProduct"><Wand2 :size="14" /> Fill headline, text & specs from product</button>
                                <a class="ctl-btn" :href="`/admin/products/${product.id}/edit`" target="_blank">Edit price, images & stock <ExternalLink :size="13" /></a>
                            </div>
                        </template>
                        <p v-else class="ctl-note">Choose an existing product. Missing details (features, specifications, delivery info) can be typed in the Marketing tab.</p>
                    </template>

                    <template v-else-if="tab === 'marketing'">
                        <p v-if="!fieldKeys.length" class="ctl-note">This page has no quick fields. Edit texts directly on the canvas.</p>
                        <div v-for="key in fieldKeys" :key="key" class="ctl-row">
                            <span class="ctl-label">{{ FIELDS[key][0] }}<small v-if="nodes[key].length > 1" class="ctl-help"> · used in {{ nodes[key].length }} places</small></span>
                            <input v-if="FIELDS[key][1] === 'text'" class="ctl-input" :value="read(key)" @change="write(key, $event.target.value)" />
                            <input v-else-if="FIELDS[key][1] === 'number'" class="ctl-input" type="number" min="1" :value="read(key)" @change="write(key, $event.target.value)" />
                            <textarea v-else-if="FIELDS[key][1] === 'textarea' || FIELDS[key][1] === 'lines'" class="ctl-input" :rows="FIELDS[key][1] === 'lines' ? 5 : 3" :value="read(key)" @change="write(key, $event.target.value)"></textarea>
                            <div v-else class="qc-image"><div class="ctl-thumb" :style="{ backgroundImage: `url(${read(key)})` }"></div><MediaPicker :model-value="read(key)" label="Replace hero image" @update:model-value="write(key, $event)" /></div>
                        </div>
                    </template>

                    <template v-else-if="tab === 'images'">
                        <p class="ctl-help">Replace, crop or set the focal point of every image. Cropping saves a new copy in the media library; original product images are never changed.</p>
                        <p v-if="!imageNodes.length" class="ctl-note">This page has no images.</p>
                        <div v-for="(item, i) in imageNodes" :key="item.node.id + i" class="qc-img">
                            <div class="ctl-thumb" :style="{ backgroundImage: `url(${item.src})` }"></div>
                            <div class="qc-img-body">
                                <strong>{{ imageLabel(item) }}</strong>
                                <template v-if="item.kind === 'gallery'">
                                    <div class="qc-gallery">
                                        <span v-for="(src, index) in item.node.props.images" :key="src + index"><img :src="src" alt="" /><button type="button" title="Move earlier" @click="moveGallery(item, index, -1)"><ArrowUp :size="11" /></button><button type="button" title="Move later" @click="moveGallery(item, index, 1)"><ArrowDown :size="11" /></button></span>
                                    </div>
                                    <MediaPicker :model-value="item.node.props.images" multiple label="Choose gallery images" @update:model-value="setGallery(item, $event)" />
                                </template>
                                <template v-else>
                                    <div class="md-inline">
                                        <MediaPicker :model-value="item.src" label="Replace / upload" @update:model-value="setImage(item, $event)" />
                                        <button type="button" class="ctl-btn" @click="cropping = item"><Crop :size="14" /> Crop</button>
                                    </div>
                                    <div class="qc-focus"><span class="ctl-help">Focal point</span><button v-for="[pos, name] in focusPoints" :key="pos" type="button" class="ctl-mini" @click="setFocus(item, pos)">{{ name }}</button></div>
                                    <div v-if="item.kind === 'image'" class="qc-focus"><span class="ctl-help">Shape</span><button v-for="r in ['', '1 / 1', '4 / 3', '16 / 9', '4 / 5']" :key="r" type="button" class="ctl-mini" @click="setRatio(item, r)">{{ r || "auto" }}</button></div>
                                </template>
                            </div>
                        </div>
                        <ImageCropper v-if="cropping" :src="cropping.src" @close="cropping = null" @done="(url) => { setImage(cropping, url); cropping = null; }" />
                    </template>

                    <template v-else-if="tab === 'order'">
                        <p v-if="!orderNodes.length" class="ctl-note">This page has no order form. Add one from Elements, Marketing, Order form.</p>
                        <template v-else>
                            <p class="ctl-help">Orders go through your normal checkout: prices, stock and shipping are checked on the server.</p>
                            <div class="ctl-row"><span class="ctl-label">Extra products the customer can choose</span><ProductPicker :model-value="orderNodes[0].props.productIds || []" multiple @update:model-value="setOrder('productIds', $event)" /></div>
                            <label class="ctl-row"><span class="ctl-label">Form title</span><input class="ctl-input" :value="orderNodes[0].props.title" @change="setOrder('title', $event.target.value)" /></label>
                            <label class="ctl-row"><span class="ctl-label">Order button text</span><input class="ctl-input" :value="orderNodes[0].props.buttonText" @change="setOrder('buttonText', $event.target.value)" /></label>
                            <label class="ctl-row"><span class="ctl-label">Payment</span><select class="ctl-input" :value="orderNodes[0].props.payment" @change="setOrder('payment', $event.target.value)"><option value="both">Cash on delivery + online (if set up)</option><option value="cod">Cash on delivery only</option></select></label>
                            <label v-for="[key, text] in orderToggles" :key="key" class="ctl-toggle"><span>{{ text }}</span><input type="checkbox" :checked="orderNodes[0].props[key] !== false" @change="setOrder(key, $event.target.checked)" /><i></i></label>
                            <div class="ctl-grid2">
                                <label class="ctl-row"><span class="ctl-label">Name label</span><input class="ctl-input" :value="orderNodes[0].props.nameLabel" @change="setOrder('nameLabel', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Phone label</span><input class="ctl-input" :value="orderNodes[0].props.phoneLabel" @change="setOrder('phoneLabel', $event.target.value)" /></label>
                            </div>
                        </template>
                    </template>

                    <template v-else>
                        <div v-if="editor.stylePresets.length" class="ctl-row">
                            <span class="ctl-label">One-click design style (content and layout stay the same)</span>
                            <div class="qc-presets"><button v-for="preset in editor.stylePresets" :key="preset.key" type="button" @click="applyPreset(preset)"><span><i v-for="c in ['primary', 'secondary', 'accent', 'surface']" :key="c" :style="{ background: preset.theme.colors[c] }"></i></span>{{ preset.name }}</button></div>
                        </div>
                        <p class="ctl-help">These colours and fonts apply to this page only. Leave a colour empty to use the global design.</p>
                        <div v-for="[key, label] in colorKeys" :key="key" class="qc-color">
                            <label class="ctl-swatch" :style="{ background: theme.colors[key] || designColor(key) }"><input type="color" :value="theme.colors[key] || designColor(key)" @input="setColor(key, $event.target.value)" /></label>
                            <span>{{ label }}</span>
                            <input class="ctl-input" :value="theme.colors[key] || ''" :placeholder="designColor(key)" @change="setColor(key, $event.target.value.trim())" />
                        </div>
                        <div class="ctl-grid2">
                            <label class="ctl-row"><span class="ctl-label">Heading font</span><select v-model="theme.fonts.heading" class="ctl-input"><option v-for="font in fonts" :key="font" :value="font">{{ font || "Global default" }}</option></select></label>
                            <label class="ctl-row"><span class="ctl-label">Body font</span><select v-model="theme.fonts.body" class="ctl-input"><option v-for="font in fonts" :key="font" :value="font">{{ font || "Global default" }}</option></select></label>
                            <label class="ctl-row"><span class="ctl-label">Button shape</span><select v-model="theme.buttonRadius" class="ctl-input"><option value="">Global default</option><option value="0px">Square</option><option value="6px">Slightly rounded</option><option value="12px">Rounded</option><option value="999px">Pill</option></select></label>
                            <label class="ctl-row"><span class="ctl-label">Page background</span><input v-model="state.settings.background.color" class="ctl-input" placeholder="#ffffff" /></label>
                        </div>
                    </template>
                </div>
            </div>
            <footer class="md-foot"><span class="ctl-help">Changes are saved as a draft automatically. Preview, then publish.</span><button type="button" class="ctl-btn primary" @click="emit('close')">Done</button></footer>
        </section>
    </div>
</template>

<style scoped>
.qc { width: min(920px, 100%); }
.qc-logo { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.qc-logo img { height: 46px; max-width: 140px; object-fit: contain; border: 1px solid #e2e8f0; border-radius: 8px; padding: 4px; }
.qc-product { display: flex; gap: 14px; align-items: center; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px; }
.qc-product img { width: 76px; height: 76px; border-radius: 10px; object-fit: cover; background: #f1f5f9; }
.qc-product p { margin: 4px 0; }
.qc-product del { color: #94a3b8; }
.qc-product small { color: #64748b; }
.qc-off { border-radius: 99px; background: #fee2e2; color: #b91c1c; padding: 1px 8px; font-size: 11px; font-weight: 700; }
.qc-image { display: grid; gap: 6px; }
.qc-img { display: grid; grid-template-columns: 110px 1fr; gap: 12px; border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px; }
.qc-img .ctl-thumb { height: 90px; }
.qc-img-body { display: grid; gap: 6px; }
.qc-focus { display: flex; flex-wrap: wrap; align-items: center; gap: 4px; }
.qc-focus .ctl-mini { width: auto; padding: 0 8px; font-size: 11px; }
.qc-gallery { display: flex; flex-wrap: wrap; gap: 6px; }
.qc-gallery span { position: relative; }
.qc-gallery img { width: 52px; height: 52px; border-radius: 6px; object-fit: cover; }
.qc-gallery button { position: absolute; bottom: 2px; width: 18px; height: 18px; border: 0; border-radius: 4px; background: rgba(15,23,42,.7); color: #fff; padding: 0; cursor: pointer; }
.qc-gallery button:first-of-type { left: 2px; }
.qc-gallery button:last-of-type { right: 2px; }
.qc-presets { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 6px; }
.qc-presets button { display: grid; gap: 6px; justify-items: start; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; padding: 8px 10px; font-size: 12px; font-weight: 600; cursor: pointer; }
.qc-presets button:hover { border-color: #2563eb; }
.qc-presets span { display: flex; gap: 3px; }
.qc-presets i { width: 18px; height: 18px; border-radius: 50%; border: 1px solid rgba(0,0,0,.08); }
.qc-color { display: grid; grid-template-columns: 32px 1fr 140px; align-items: center; gap: 10px; }
</style>
