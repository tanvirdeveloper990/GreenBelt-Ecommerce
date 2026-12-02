<script setup>
import { computed, ref } from "vue";
import { useLanding } from "../context";
import Icon from "../Icon.vue";
import Stars from "../Stars.vue";

const props = defineProps({ node: { type: Object, required: true } });
const lp = useLanding();
const p = computed(() => props.node.props || {});
const type = computed(() => props.node.type);
const editing = computed(() => lp.mode === "edit");
const inline = computed(() => editing.value && lp.editingId === props.node.id);
const lightbox = ref(null);
const closed = ref(false);
const baValue = ref(Number(p.value.start ?? 50));

const target = (newTab) => (newTab ? "_blank" : undefined);
const rel = (newTab) => (newTab ? "noopener noreferrer" : undefined);
function linkClick(event, link) {
    if (editing.value) return event.preventDefault();
    if (link?.startsWith("#") && link.length > 1) {
        const element = document.getElementById(link.slice(1));
        if (element) {
            event.preventDefault();
            element.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    }
}
function finishInline(event, key) {
    lp.onInlineEdit?.(props.node.id, key, key === "html" ? event.target.innerHTML : event.target.innerText);
}

const video = computed(() => {
    const url = String(p.value.url || "").trim();
    const yt = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{11})/);
    if (yt) {
        const q = new URLSearchParams({ rel: "0", autoplay: p.value.autoplay ? "1" : "0", mute: p.value.muted || p.value.autoplay ? "1" : "0", loop: p.value.loop ? "1" : "0", controls: p.value.controls === false ? "0" : "1", playlist: p.value.loop ? yt[1] : "" });
        return { kind: "embed", src: `https://www.youtube-nocookie.com/embed/${yt[1]}?${q}` };
    }
    const vimeo = url.match(/vimeo\.com\/(?:video\/)?(\d+)/);
    if (vimeo) return { kind: "embed", src: `https://player.vimeo.com/video/${vimeo[1]}?autoplay=${p.value.autoplay ? 1 : 0}&muted=${p.value.muted ? 1 : 0}&loop=${p.value.loop ? 1 : 0}` };
    if (/^(https?:\/\/|\/)/.test(url)) return { kind: "file", src: url };
    return null;
});
const buttonClass = computed(() => ["lp-btn", `lp-btn-${p.value.variant || "primary"}`, `lp-btn-${p.value.size || "md"}`, p.value.fullWidth && "lp-btn-full"]);
const dividerLine = computed(() => ({ borderTop: `${p.value.weight || "1px"} ${p.value.lineStyle || "solid"} ${p.value.color || "#e5e7eb"}` }));
const brandish = (text) => String(text || "");
</script>

<template>
    <component :is="p.tag || 'h2'" v-if="type === 'heading'" :class="['lp-heading', 'lp-h-' + (/^h[1-6]$/.test(p.tag) ? p.tag : 'h2')]">
        <span v-if="inline" contenteditable="true" spellcheck="false" @blur="finishInline($event, 'text')" @keydown.enter.exact.prevent="$event.target.blur()">{{ p.text }}</span>
        <a v-else-if="p.link" :href="p.link" @click="linkClick($event, p.link)">{{ p.text }}</a>
        <template v-else>{{ p.text }}</template>
    </component>

    <div v-else-if="type === 'text'" class="lp-text">
        <div v-if="inline" contenteditable="true" spellcheck="false" @blur="finishInline($event, 'html')" v-html="p.html"></div>
        <div v-else v-html="p.html"></div>
    </div>

    <figure v-else-if="type === 'image'" class="lp-image">
        <a v-if="p.link && p.src" :href="p.link" :target="target(p.newTab)" :rel="rel(p.newTab)" @click="linkClick($event, p.link)"><img :src="p.src" :alt="p.alt || ''" loading="lazy" decoding="async" /></a>
        <img v-else-if="p.src" :src="p.src" :alt="p.alt || ''" loading="lazy" decoding="async" :style="p.lightbox ? 'cursor:zoom-in' : ''" @click="p.lightbox && !editing && (lightbox = p.src)" />
        <div v-else class="lp-placeholder">Choose an image</div>
        <figcaption v-if="p.caption">{{ p.caption }}</figcaption>
        <Teleport v-if="lightbox" to="body"><div class="lp-lightbox" @click="lightbox = null"><img :src="lightbox" :alt="p.alt || ''" /></div></Teleport>
    </figure>

    <div v-else-if="type === 'video'" class="lp-video">
        <iframe v-if="video?.kind === 'embed'" :src="video.src" loading="lazy" title="Video" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen :style="editing ? 'pointer-events:none' : ''"></iframe>
        <video v-else-if="video?.kind === 'file'" :src="video.src" :poster="p.poster || undefined" :autoplay="p.autoplay" :muted="p.muted || p.autoplay" :loop="p.loop" :controls="p.controls !== false" playsinline preload="metadata"></video>
        <div v-else class="lp-placeholder" style="position:absolute;inset:0">Add a YouTube, Vimeo or video URL</div>
    </div>

    <a v-else-if="type === 'button'" :class="buttonClass" :href="p.link || '#'" :target="target(p.newTab)" :rel="rel(p.newTab)" @click="linkClick($event, p.link)">
        <Icon v-if="p.icon && p.iconPosition === 'before'" :name="p.icon" />
        <span v-if="inline" contenteditable="true" @blur="finishInline($event, 'text')" @keydown.enter.prevent="$event.target.blur()">{{ p.text }}</span>
        <span v-else>{{ p.text }}</span>
        <Icon v-if="p.icon && p.iconPosition !== 'before'" :name="p.icon" />
    </a>

    <div v-else-if="type === 'icon'" class="lp-icon-wrap" :style="{ justifyContent: 'inherit' }">
        <component :is="p.link ? 'a' : 'span'" :href="p.link || undefined" :class="['lp-icon', p.view !== 'default' && 'lp-icon-' + p.view]" @click="p.link && linkClick($event, p.link)"><Icon :name="p.icon" /></component>
    </div>

    <div v-else-if="type === 'divider'" class="lp-divider" :style="{ justifyContent: p.align || 'center' }">
        <div :style="{ display: 'flex', alignItems: 'center', gap: '12px', width: p.length || '100%' }">
            <i :style="dividerLine"></i>
            <template v-if="p.text"><span>{{ p.text }}</span><i :style="dividerLine"></i></template>
        </div>
    </div>

    <div v-else-if="type === 'spacer'" aria-hidden="true"></div>

    <div v-else-if="type === 'html'" class="lp-html" v-html="p.code"></div>

    <div v-else-if="type === 'icon-box' || type === 'image-box'" :class="['lp-box', 'lp-box-' + (p.position || 'top')]">
        <span v-if="type === 'icon-box'" class="lp-icon"><Icon :name="p.icon" /></span>
        <img v-else-if="p.src" class="lp-box-img" :src="p.src" :alt="p.title || ''" loading="lazy" />
        <div v-else class="lp-placeholder lp-box-img" style="min-height:120px">Image</div>
        <div style="display:flex;flex-direction:column;gap:6px;min-width:0;flex:1">
            <h3 class="lp-box-title"><a v-if="p.link" :href="p.link" style="text-decoration:none" @click="linkClick($event, p.link)">{{ p.title }}</a><template v-else>{{ p.title }}</template></h3>
            <p v-if="p.text" class="lp-box-text">{{ p.text }}</p>
        </div>
    </div>

    <div v-else-if="type === 'progress'" class="lp-progress">
        <div class="lp-progress-head"><span>{{ p.label }}</span><span v-if="p.showPercent">{{ p.percent }}%</span></div>
        <div class="lp-progress-track" :style="{ background: p.trackColor, height: p.thickness || '10px' }">
            <div class="lp-progress-bar" :style="{ width: Math.max(0, Math.min(100, Number(p.percent) || 0)) + '%', background: p.barColor }"></div>
        </div>
    </div>

    <div v-else-if="type === 'star-rating'" class="lp-rating" :style="{ justifyContent: 'inherit' }">
        <Stars :rating="Number(p.rating) || 0" :max="Number(p.max) || 5" :color="p.starColor" :size="p.starSize" />
        <span v-if="p.label" class="lp-rating-label">{{ p.label }}</span>
    </div>

    <ul v-else-if="type === 'icon-list'" :class="['lp-icon-list', p.layout === 'inline' && 'is-inline', p.layout === 'grid' && 'is-grid']">
        <li v-for="(item, index) in p.items || []" :key="index">
            <span class="lp-icon"><Icon :name="item.icon || 'check'" /></span>
            <a v-if="item.link" :href="item.link" @click="linkClick($event, item.link)">{{ item.text }}</a>
            <span v-else>{{ item.text }}</span>
        </li>
    </ul>

    <div v-else-if="type === 'badge'"><span :class="['lp-badge', 'lp-badge-' + (p.shape || 'pill')]" :style="{ background: p.bg, color: p.color }">{{ p.text }}</span></div>

    <div v-else-if="type === 'specs'">
        <h3 v-if="p.title" class="lp-specs-title">{{ p.title }}</h3>
        <table :class="['lp-specs', p.striped && 'is-striped']"><tbody><tr v-for="(row, index) in p.items || []" :key="index"><th>{{ row.label }}</th><td>{{ row.value }}</td></tr></tbody></table>
    </div>

    <div v-else-if="type === 'gallery'" class="lp-gallery">
        <img v-for="(src, index) in p.images || []" :key="index" :src="src" alt="" loading="lazy" @click="p.lightbox && !editing && (lightbox = src)" />
        <div v-if="!(p.images || []).length" class="lp-placeholder" style="grid-column:1/-1">Choose gallery images</div>
        <Teleport v-if="lightbox" to="body"><div class="lp-lightbox" @click="lightbox = null"><img :src="lightbox" alt="" /></div></Teleport>
    </div>

    <div v-else-if="type === 'announcement'" v-show="!closed" class="lp-announce">
        <div v-if="p.marquee" class="lp-marquee"><span>{{ p.text }}<a v-if="p.link && p.linkText" :href="p.link" style="margin-left:12px">{{ p.linkText }}</a></span></div>
        <template v-else><span>{{ p.text }}</span><a v-if="p.link && p.linkText" :href="p.link" @click="linkClick($event, p.link)">{{ p.linkText }}</a></template>
        <button v-if="p.dismissible" type="button" class="lp-announce-close" aria-label="Close" @click="!editing && (closed = true)">×</button>
    </div>

    <div v-else-if="type === 'before-after'" class="lp-ba" :style="{ '--lp-ba': baValue + '%' }">
        <template v-if="p.before && p.after">
            <img :src="p.before" :alt="p.beforeLabel || 'Before'" loading="lazy" />
            <img class="lp-ba-after" :src="p.after" :alt="p.afterLabel || 'After'" loading="lazy" />
            <span class="lp-ba-handle"></span>
            <span v-if="p.beforeLabel" class="lp-ba-label" style="left:12px">{{ p.beforeLabel }}</span>
            <span v-if="p.afterLabel" class="lp-ba-label" style="right:12px">{{ p.afterLabel }}</span>
            <input v-model.number="baValue" type="range" min="0" max="100" aria-label="Compare images" />
        </template>
        <div v-else class="lp-placeholder" style="position:absolute;inset:0">Choose a before and an after image</div>
    </div>

    <div v-else class="lp-placeholder">Unknown element: {{ brandish(type) }}</div>
</template>
