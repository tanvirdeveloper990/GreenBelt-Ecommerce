<script setup>
// Page settings: general, SEO, layout, header/footer, fonts, code & tracking.
import { computed, ref } from "vue";
import { X } from "@lucide/vue";
import MediaPicker from "../../Components/MediaPicker.vue";
import ColorInput from "./controls/ColorInput.vue";
import ProductPicker from "./controls/ProductPicker.vue";
import { useEditor } from "./useEditor";

const emit = defineEmits(["close"]);
const editor = useEditor();
const { state } = editor;
const s = computed(() => state.settings);
const tab = ref("general");
const tabs = [["general", "General"], ["seo", "SEO & sharing"], ["layout", "Layout"], ["fonts", "Fonts"], ["code", "Code & tracking"]];
const slugify = (text) => String(text || "").toLowerCase().replace(/[^a-z0-9\s-]/g, "").trim().replace(/[\s_]+/g, "-").replace(/-+/g, "-").slice(0, 150);
const newFont = ref("");
function addFont() {
    const font = newFont.value.trim();
    if (/^[A-Za-z0-9 ]{2,60}$/.test(font) && !s.value.fonts.includes(font)) s.value.fonts.push(font);
    newFont.value = "";
}
const origin = window.location.origin;
const seoTitle = computed(() => s.value.seo.title || state.page.title);
</script>

<template>
    <div class="md-backdrop" @click.self="emit('close')">
        <section class="md" role="dialog" aria-modal="true" aria-label="Page settings">
            <header class="md-head"><h2>Page settings</h2><button type="button" class="md-x" aria-label="Close" @click="emit('close')"><X :size="18" /></button></header>
            <div class="md-layout">
                <nav class="md-nav"><button v-for="[key, label] in tabs" :key="key" type="button" :class="{ active: tab === key }" @click="tab = key">{{ label }}</button></nav>
                <div class="md-body">
                    <template v-if="tab === 'general'">
                        <label class="ctl-row"><span class="ctl-label">Page title</span><input v-model="state.page.title" class="ctl-input" maxlength="200" /></label>
                        <label class="ctl-row"><span class="ctl-label">URL slug</span><div class="md-slug"><em>{{ origin }}/pages/</em><input class="ctl-input" :value="state.page.slug" maxlength="160" @change="state.page.slug = slugify($event.target.value) || state.page.slug" /></div></label>
                        <div class="ctl-row"><span class="ctl-label">Page product (used by product widgets & order form)</span><ProductPicker :model-value="state.page.product_id" empty-label="No product" @update:model-value="state.page.product_id = $event || null" /></div>
                        <div class="ctl-row"><span class="ctl-label">Status</span><p class="md-status">{{ state.page.live ? "Published — visible to customers" : state.page.status === "scheduled" ? "Scheduled for " + new Date(state.page.publish_at).toLocaleString() : "Draft — only admins can preview it" }}</p></div>
                        <div class="ctl-row">
                            <span class="ctl-label">Password protection</span>
                            <p class="md-status">{{ state.page.has_password ? "This page asks visitors for a password." : "Anyone with the link can open this page." }}</p>
                            <div class="ctl-seg">
                                <button type="button" :class="{ on: state.password.action === 'keep' }" @click="state.password.action = 'keep'">Keep</button>
                                <button type="button" :class="{ on: state.password.action === 'set' }" @click="state.password.action = 'set'">{{ state.page.has_password ? "Change password" : "Set password" }}</button>
                                <button v-if="state.page.has_password" type="button" :class="{ on: state.password.action === 'clear' }" @click="state.password.action = 'clear'">Remove</button>
                            </div>
                            <input v-if="state.password.action === 'set'" v-model="state.password.value" class="ctl-input" type="text" minlength="4" placeholder="At least 4 characters" autocomplete="off" />
                            <small v-if="state.password.action !== 'keep'" class="ctl-help">Saved with the next save or publish.</small>
                        </div>
                    </template>

                    <template v-else-if="tab === 'seo'">
                        <label class="ctl-row"><span class="ctl-label">SEO title</span><input v-model="s.seo.title" class="ctl-input" maxlength="200" :placeholder="state.page.title" /><small class="ctl-help">{{ seoTitle.length }}/60 characters recommended</small></label>
                        <label class="ctl-row"><span class="ctl-label">Meta description</span><textarea v-model="s.seo.description" class="ctl-input" rows="3" maxlength="500"></textarea><small class="ctl-help">{{ s.seo.description.length }}/160 characters recommended</small></label>
                        <label class="ctl-row"><span class="ctl-label">Keywords</span><input v-model="s.seo.keywords" class="ctl-input" maxlength="300" placeholder="comma, separated" /></label>
                        <label class="ctl-row"><span class="ctl-label">Canonical URL</span><input v-model="s.seo.canonical" class="ctl-input" :placeholder="`${origin}/pages/${state.page.slug}`" /></label>
                        <div class="md-google">
                            <small>{{ origin }}/pages/{{ state.page.slug }}</small>
                            <strong>{{ seoTitle }}</strong>
                            <p>{{ s.seo.description || "Add a meta description so people know what this page offers." }}</p>
                        </div>
                        <p class="ctl-sub">Social sharing (Open Graph)</p>
                        <label class="ctl-row"><span class="ctl-label">Share title</span><input v-model="s.seo.ogTitle" class="ctl-input" :placeholder="seoTitle" /></label>
                        <label class="ctl-row"><span class="ctl-label">Share description</span><textarea v-model="s.seo.ogDescription" class="ctl-input" rows="2" :placeholder="s.seo.description"></textarea></label>
                        <div class="ctl-row"><span class="ctl-label">Share image (1200×630)</span>
                            <div v-if="s.seo.ogImage" class="ctl-thumb" :style="{ backgroundImage: `url(${s.seo.ogImage})` }"></div>
                            <input v-model="s.seo.ogImage" class="ctl-input" placeholder="Image URL" />
                            <MediaPicker v-model="s.seo.ogImage" />
                        </div>
                        <p class="ctl-sub">Search engines</p>
                        <label class="ctl-toggle"><span>Allow search engines to index this page</span><input v-model="s.seo.index" type="checkbox" /><i></i></label>
                        <label class="ctl-toggle"><span>Allow search engines to follow links</span><input v-model="s.seo.follow" type="checkbox" /><i></i></label>
                    </template>

                    <template v-else-if="tab === 'layout'">
                        <label class="ctl-row"><span class="ctl-label">Content width (boxed sections), px</span><input v-model.number="s.contentWidth" class="ctl-input" type="number" min="600" max="2400" /></label>
                        <label class="ctl-row"><span class="ctl-label">Page background color</span><ColorInput v-model="s.background.color" /></label>
                        <div class="ctl-row"><span class="ctl-label">Page background image</span><input v-model="s.background.image" class="ctl-input" placeholder="Image URL" /><MediaPicker v-model="s.background.image" /></div>
                        <p class="ctl-sub">Store header & footer</p>
                        <label class="ctl-toggle"><span>Show the store's default header</span><input v-model="s.showStoreHeader" type="checkbox" /><i></i></label>
                        <label class="ctl-toggle"><span>Show the store's default footer</span><input v-model="s.showStoreFooter" type="checkbox" /><i></i></label>
                        <small class="ctl-help">For a custom header or footer, add the Header / Footer elements from the “Header & footer” group.</small>
                        <p class="ctl-sub">Responsive breakpoints (max width, px)</p>
                        <div class="ctl-grid2">
                            <label class="ctl-row"><span class="ctl-label">Laptop</span><input v-model.number="s.breakpoints.laptop" class="ctl-input" type="number" min="900" max="1920" /></label>
                            <label class="ctl-row"><span class="ctl-label">Tablet</span><input v-model.number="s.breakpoints.tablet" class="ctl-input" type="number" min="600" max="1366" /></label>
                            <label class="ctl-row"><span class="ctl-label">Mobile landscape</span><input v-model.number="s.breakpoints.mobileLandscape" class="ctl-input" type="number" min="480" max="1024" /></label>
                            <label class="ctl-row"><span class="ctl-label">Mobile</span><input v-model.number="s.breakpoints.mobile" class="ctl-input" type="number" min="320" max="767" /></label>
                        </div>
                    </template>

                    <template v-else-if="tab === 'fonts'">
                        <p class="ctl-help">The global fonts ({{ state.design.fonts.heading }} / {{ state.design.fonts.body }}) load automatically. Add more Google Fonts to use them in Style → Typography.</p>
                        <div class="md-inline"><input v-model="newFont" class="ctl-input" placeholder="Google font name, e.g. Poppins" @keydown.enter.prevent="addFont" /><button type="button" class="ctl-btn" @click="addFont">Add font</button></div>
                        <div class="ctl-chips"><span v-for="(font, index) in s.fonts" :key="font" class="ctl-chip" :style="{ fontFamily: font }">{{ font }}<button type="button" @click="s.fonts.splice(index, 1)">×</button></span></div>
                        <p class="ctl-sub">Custom font files</p>
                        <div v-for="(font, index) in s.customFonts" :key="index" class="md-inline">
                            <input v-model="font.family" class="ctl-input" placeholder="Family name" />
                            <input v-model="font.url" class="ctl-input" placeholder="https://…/font.woff2" />
                            <button type="button" class="ctl-mini" @click="s.customFonts.splice(index, 1)">×</button>
                        </div>
                        <button type="button" class="ctl-btn" @click="s.customFonts.push({ family: '', url: '' })">Add custom font</button>
                    </template>

                    <template v-else>
                        <label class="ctl-row"><span class="ctl-label">Page custom CSS</span><textarea v-model="s.customCss" class="ctl-input ctl-code" rows="7" spellcheck="false" placeholder=".lp-root h2 { letter-spacing: -0.02em; }"></textarea><small class="ctl-help">Imports, scripts and expressions are removed when saving.</small></label>
                        <p class="ctl-sub">Tracking (only on this page, in addition to the store's GTM / Pixel)</p>
                        <div class="ctl-grid2">
                            <label class="ctl-row"><span class="ctl-label">Facebook Pixel ID</span><input v-model="s.tracking.fbPixelId" class="ctl-input" placeholder="1234567890" /></label>
                            <label class="ctl-row"><span class="ctl-label">Google Analytics ID</span><input v-model="s.tracking.gaId" class="ctl-input" placeholder="G-XXXXXXX" /></label>
                            <label class="ctl-row"><span class="ctl-label">Google Tag Manager ID</span><input v-model="s.tracking.gtmId" class="ctl-input" placeholder="GTM-XXXXXX" /></label>
                        </div>
                        <p class="ctl-sub">Custom scripts</p>
                        <p v-if="!editor.canScripts" class="md-warn">Your role cannot add scripts. Ask the store owner for the “landing_pages.scripts” permission.</p>
                        <label class="ctl-row"><span class="ctl-label">Head scripts (inside &lt;head&gt;)</span><textarea v-model="s.headScripts" class="ctl-input ctl-code" rows="4" spellcheck="false" :disabled="!editor.canScripts"></textarea></label>
                        <label class="ctl-row"><span class="ctl-label">Body scripts (end of &lt;body&gt;)</span><textarea v-model="s.bodyScripts" class="ctl-input ctl-code" rows="4" spellcheck="false" :disabled="!editor.canScripts"></textarea></label>
                        <label class="ctl-row"><span class="ctl-label">Custom JavaScript</span><textarea v-model="s.customJs" class="ctl-input ctl-code" rows="5" spellcheck="false" :disabled="!editor.canScripts" placeholder="console.log('Hello');"></textarea><small class="ctl-help">Runs only on the published page and the preview, never inside the editor.</small></label>
                    </template>
                </div>
            </div>
            <footer class="md-foot"><span class="ctl-help">Changes are kept as a draft automatically.</span><button type="button" class="ctl-btn primary" @click="emit('close')">Done</button></footer>
        </section>
    </div>
</template>
