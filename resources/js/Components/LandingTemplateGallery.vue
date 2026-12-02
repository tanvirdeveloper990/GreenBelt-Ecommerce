<script setup>
// Template marketplace grid: search, category filter, full-page desktop/mobile preview, use template.
import { computed, ref } from "vue";
import { Check, ExternalLink, Eye, Monitor, Search, Smartphone, X } from "@lucide/vue";

const props = defineProps({
    templates: { type: Array, required: true },
    categories: { type: Object, default: () => ({}) },
    selectedId: { type: Number, default: null },
    actionLabel: { type: String, default: "Use this template" },
    previewProduct: { type: Number, default: null },
});
const emit = defineEmits(["use"]);
const search = ref("");
const category = ref("");
const previewing = ref(null);
const device = ref("desktop");
const pages = computed(() => props.templates.filter((t) => t.kind === "page"));
const counts = computed(() => pages.value.reduce((map, t) => ({ ...map, [t.category]: (map[t.category] || 0) + 1 }), {}));
const categoryKeys = computed(() => Object.keys(counts.value).sort((a, b) => (props.categories[a] || a).localeCompare(props.categories[b] || b)));
const list = computed(() => {
    const term = search.value.trim().toLowerCase();
    return pages.value
        .filter((t) => !category.value || t.category === category.value)
        .filter((t) => !term || `${t.name} ${t.description || ""} ${props.categories[t.category] || ""}`.toLowerCase().includes(term))
        .sort((a, b) => a.name.localeCompare(b.name));
});
const previewSrc = (t) => `/admin/landing-templates/${t.id}/preview${props.previewProduct ? `?product=${props.previewProduct}` : ""}`;
function use(t) {
    previewing.value = null;
    emit("use", t);
}
</script>

<template>
    <div class="tg">
        <div class="tg-bar">
            <label class="tg-search"><Search :size="16" /><input v-model="search" type="search" placeholder="Search templates" /></label>
            <div class="tg-chips">
                <button type="button" :class="{ active: !category }" @click="category = ''">All <b>{{ pages.length }}</b></button>
                <button v-for="key in categoryKeys" :key="key" type="button" :class="{ active: category === key }" @click="category = key">{{ categories[key] || key }} <b>{{ counts[key] }}</b></button>
            </div>
        </div>

        <div class="tg-grid">
            <slot name="first" />
            <article v-for="t in list" :key="t.id" :class="['tg-card', { selected: selectedId === t.id }]">
                <button type="button" class="tg-thumb" :aria-label="`Preview ${t.name}`" @click="previewing = t; device = 'desktop'">
                    <img v-if="t.thumbnail" :src="t.thumbnail" alt="" loading="lazy" decoding="async" />
                    <span v-else class="tg-initial">{{ t.name[0] }}</span>
                    <span v-if="!t.is_system" class="tg-badge mine">My template</span>
                    <span class="tg-hover"><Eye :size="18" /> Preview</span>
                    <Check v-if="selectedId === t.id" class="tg-check" :size="18" />
                </button>
                <div class="tg-info">
                    <small>{{ categories[t.category] || t.category }}</small>
                    <strong>{{ t.name }}</strong>
                    <p v-if="t.description">{{ t.description }}</p>
                </div>
                <div class="tg-actions">
                    <button type="button" class="tg-btn" title="Desktop preview" @click="previewing = t; device = 'desktop'"><Monitor :size="15" /></button>
                    <button type="button" class="tg-btn" title="Mobile preview" @click="previewing = t; device = 'mobile'"><Smartphone :size="15" /></button>
                    <a class="tg-btn" :href="previewSrc(t)" target="_blank" title="Live preview in a new tab"><ExternalLink :size="15" /></a>
                    <button type="button" class="tg-use" @click="use(t)">{{ selectedId === t.id ? "Selected" : actionLabel }}</button>
                </div>
            </article>
            <p v-if="!list.length" class="tg-empty">No template matches your search.</p>
        </div>

        <div v-if="previewing" class="tg-modal" @click.self="previewing = null">
            <div class="tg-frame-head">
                <div><strong>{{ previewing.name }}</strong><small>{{ categories[previewing.category] || previewing.category }}</small></div>
                <div class="tg-devices">
                    <button type="button" :class="{ active: device === 'desktop' }" @click="device = 'desktop'"><Monitor :size="16" /> Desktop</button>
                    <button type="button" :class="{ active: device === 'mobile' }" @click="device = 'mobile'"><Smartphone :size="16" /> Mobile</button>
                </div>
                <div class="tg-frame-actions">
                    <a class="tg-btn" :href="previewSrc(previewing)" target="_blank" title="Open in new tab"><ExternalLink :size="15" /></a>
                    <button type="button" class="tg-use" @click="use(previewing)">{{ actionLabel }}</button>
                    <button type="button" class="tg-btn" aria-label="Close preview" @click="previewing = null"><X :size="16" /></button>
                </div>
            </div>
            <div class="tg-stage">
                <iframe :key="previewing.id" :src="previewSrc(previewing)" :class="['tg-iframe', device]" title="Template preview" loading="lazy"></iframe>
            </div>
        </div>
    </div>
</template>

<style scoped>
.tg-bar { display: grid; gap: 12px; margin-bottom: 18px; }
.tg-search { display: flex; align-items: center; gap: 8px; max-width: 420px; height: 42px; border: 1px solid #d1d5db; border-radius: 12px; background: #fff; padding: 0 12px; color: #94a3b8; }
.tg-search input { flex: 1; border: 0; outline: none; font-size: 14px; background: transparent; }
.tg-chips { display: flex; flex-wrap: wrap; gap: 6px; }
.tg-chips button { display: inline-flex; align-items: center; gap: 6px; border: 1px solid #e5e7eb; border-radius: 999px; background: #fff; padding: 6px 12px; color: #475569; font-size: 12.5px; font-weight: 600; cursor: pointer; }
.tg-chips button b { border-radius: 99px; background: #f1f5f9; padding: 0 7px; font-size: 11px; }
.tg-chips button.active { border-color: #16745b; background: #16745b; color: #fff; }
.tg-chips button.active b { background: rgba(255,255,255,.2); }
.tg-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 18px; }
.tg-card { display: flex; flex-direction: column; overflow: hidden; border: 1px solid #e5e7eb; border-radius: 16px; background: #fff; transition: box-shadow .2s, transform .2s, border-color .2s; }
.tg-card:hover { transform: translateY(-2px); box-shadow: 0 16px 40px rgba(15, 23, 42, .1); }
.tg-card.selected { border-color: #16745b; box-shadow: 0 0 0 2px #16745b; }
.tg-thumb { position: relative; display: grid; aspect-ratio: 16 / 11; place-items: center; border: 0; padding: 0; background: linear-gradient(135deg, #0f172a, #16745b) center / cover no-repeat; cursor: zoom-in; }
.tg-initial { color: #fff; font-size: 44px; font-weight: 800; }
.tg-badge { position: absolute; top: 10px; left: 10px; display: inline-flex; align-items: center; gap: 4px; border-radius: 99px; background: #f59e0b; padding: 4px 10px; color: #1f1300; font-size: 11px; font-weight: 800; box-shadow: 0 4px 12px rgba(0,0,0,.2); }
.tg-badge.mine { background: #e0e7ff; color: #3730a3; }
.tg-thumb > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.tg-hover { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; gap: 6px; background: rgba(15, 23, 42, .45); color: #fff; font-weight: 700; opacity: 0; transition: opacity .2s; }
.tg-thumb:hover .tg-hover, .tg-thumb:focus-visible .tg-hover { opacity: 1; }
.tg-check { position: absolute; top: 10px; right: 10px; border-radius: 50%; background: #16745b; color: #fff; padding: 2px; }
.tg-info { display: grid; flex: 1; align-content: start; gap: 4px; padding: 14px 16px 8px; }
.tg-info small { color: #16745b; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
.tg-info strong { color: #0f172a; font-size: 15.5px; }
.tg-info p { display: -webkit-box; margin: 2px 0 0; overflow: hidden; color: #64748b; font-size: 12.5px; line-height: 1.5; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
.tg-actions, .tg-frame-actions { display: flex; align-items: center; gap: 6px; padding: 10px 16px 16px; }
.tg-btn { display: grid; width: 36px; height: 36px; flex: 0 0 36px; place-items: center; border: 1px solid #e5e7eb; border-radius: 10px; background: #fff; color: #475569; cursor: pointer; text-decoration: none; }
.tg-btn:hover { border-color: #16745b; color: #16745b; }
.tg-use { height: 36px; flex: 1; border: 0; border-radius: 10px; background: #16745b; padding: 0 14px; color: #fff; font-size: 13px; font-weight: 700; cursor: pointer; white-space: nowrap; }
.tg-use:hover { background: #0f5a46; }
.tg-empty { grid-column: 1 / -1; padding: 40px; color: #64748b; text-align: center; }
.tg-modal { position: fixed; inset: 0; z-index: 200; display: flex; flex-direction: column; background: rgba(15, 23, 42, .78); padding: 18px; }
.tg-frame-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; border-radius: 14px 14px 0 0; background: #fff; padding: 10px 14px; }
.tg-frame-head strong { display: block; color: #0f172a; }
.tg-frame-head small { color: #64748b; }
.tg-frame-actions { padding: 0; }
.tg-frame-actions .tg-use { flex: 0 0 auto; }
.tg-devices { display: flex; gap: 2px; border-radius: 10px; background: #f1f5f9; padding: 3px; }
.tg-devices button { display: inline-flex; align-items: center; gap: 6px; border: 0; border-radius: 8px; background: none; padding: 6px 12px; color: #475569; font-size: 13px; font-weight: 600; cursor: pointer; }
.tg-devices button.active { background: #fff; color: #0f172a; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
.tg-stage { display: flex; min-height: 0; flex: 1; justify-content: center; overflow: auto; border-radius: 0 0 14px 14px; background: #e2e8f0; }
.tg-iframe { width: 100%; height: 100%; border: 0; background: #fff; }
.tg-iframe.mobile { width: 390px; max-width: 100%; margin: 14px 0; border-radius: 28px; box-shadow: 0 0 0 10px #0f172a, 0 20px 50px rgba(0,0,0,.4); height: calc(100% - 28px); }
@media (max-width: 640px) { .tg-modal { padding: 0; } .tg-frame-head, .tg-stage { border-radius: 0; } }
</style>
