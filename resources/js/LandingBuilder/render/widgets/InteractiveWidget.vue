<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { ChevronDown, Minus, Plus } from "@lucide/vue";
import { useLanding } from "../context";

const props = defineProps({ node: { type: Object, required: true } });
const lp = useLanding();
const p = computed(() => props.node.props || {});
const type = computed(() => props.node.type);
const editing = computed(() => lp.mode === "edit");
const root = ref(null);

// Accordion / toggle / FAQ
const items = computed(() => (type.value === "faq" && p.value.source === "store"
    ? (lp.catalog?.faqs || []).map((faq) => ({ title: faq.question, html: faq.answer }))
    : p.value.items || []));
const open = ref(new Set(p.value.openFirst ? [0] : []));
function toggle(index) {
    const next = new Set(p.value.multiple ? open.value : []);
    if (open.value.has(index)) next.delete(index);
    else next.add(index);
    open.value = next;
}
const faqSchema = computed(() => {
    if (type.value !== "faq" || !p.value.schema || editing.value || !items.value.length) return "";
    const strip = (html) => String(html || "").replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim();
    return JSON.stringify({ "@context": "https://schema.org", "@type": "FAQPage", mainEntity: items.value.map((item) => ({ "@type": "Question", name: item.title, acceptedAnswer: { "@type": "Answer", text: strip(item.html) } })) }).replace(/</g, "\\u003c");
});

// Tabs
const activeTab = ref(0);

// Counter
const counterValue = ref(Number(p.value.from) || 0);
const counterText = computed(() => {
    const value = Math.round(counterValue.value);
    return (p.value.prefix || "") + (p.value.separator ? value.toLocaleString("en-US") : String(value)) + (p.value.suffix || "");
});
function runCounter() {
    const from = Number(p.value.from) || 0;
    const to = Number(p.value.to) || 0;
    const duration = Math.max(100, Number(p.value.duration) || 2000);
    const start = performance.now();
    const step = (now) => {
        const t = Math.min(1, (now - start) / duration);
        counterValue.value = from + (to - from) * (1 - Math.pow(1 - t, 3));
        if (t < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}
watch(() => [p.value.from, p.value.to], () => { if (editing.value) counterValue.value = Number(p.value.to) || 0; });

// Countdown
const now = ref(Date.now());
let timer;
const evergreenEnd = ref(0);
const endsAt = computed(() => {
    if (p.value.mode === "date") return p.value.date ? new Date(p.value.date).getTime() : 0;
    return evergreenEnd.value;
});
const remaining = computed(() => Math.max(0, endsAt.value - now.value));
const parts = computed(() => {
    const total = Math.floor(remaining.value / 1000);
    const values = { days: Math.floor(total / 86400), hours: Math.floor((total % 86400) / 3600), minutes: Math.floor((total % 3600) / 60), seconds: total % 60 };
    if (!p.value.showDays) values.hours += values.days * 24;
    return [["days", p.value.showDays], ["hours", p.value.showHours], ["minutes", p.value.showMinutes], ["seconds", p.value.showSeconds]]
        .filter(([, show]) => show !== false)
        .map(([key]) => ({ key, value: String(values[key]).padStart(2, "0"), label: p.value.labels?.[key] || key }));
});
function setupEvergreen() {
    const minutes = Math.max(1, Number(p.value.minutes) || 60);
    if (editing.value) {
        evergreenEnd.value = Date.now() + minutes * 60000;
        return;
    }
    const key = `lp-countdown:${lp.page?.id}:${props.node.id}:${minutes}`;
    let end = 0;
    try { end = Number(window.localStorage.getItem(key)) || 0; } catch {}
    if (!end || end < Date.now()) {
        end = Date.now() + minutes * 60000;
        try { window.localStorage.setItem(key, String(end)); } catch {}
    }
    evergreenEnd.value = end;
}
watch(() => [p.value.mode, p.value.minutes], () => { if (type.value === "countdown") setupEvergreen(); });

let observer;
onMounted(() => {
    if (type.value === "countdown") {
        setupEvergreen();
        timer = setInterval(() => { now.value = Date.now(); }, 1000);
    }
    if (type.value === "counter") {
        if (editing.value) counterValue.value = Number(p.value.to) || 0;
        else {
            const target = root.value;
            observer = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    runCounter();
                    observer.disconnect();
                }
            }, { threshold: 0.3 });
            if (target) observer.observe(target);
        }
    }
});
onBeforeUnmount(() => {
    clearInterval(timer);
    observer?.disconnect();
});
</script>

<template>
    <div v-if="type === 'accordion' || type === 'toggle' || type === 'faq'" class="lp-accordion">
        <div v-for="(item, index) in items" :key="index" :class="['lp-acc-item', open.has(index) && 'is-open']">
            <button type="button" class="lp-acc-head" :aria-expanded="open.has(index)" @click="toggle(index)">
                <span>{{ item.title }}</span>
                <ChevronDown v-if="p.icon === 'chevron'" class="is-chevron" :size="18" />
                <Minus v-else-if="open.has(index)" :size="18" /><Plus v-else :size="18" />
            </button>
            <div v-show="open.has(index)" class="lp-acc-body" v-html="item.html"></div>
        </div>
        <p v-if="!items.length && editing" class="lp-placeholder" style="min-height:80px">No questions yet.</p>
        <component :is="'script'" v-if="faqSchema" type="application/ld+json" v-text="faqSchema"></component>
    </div>

    <div v-else-if="type === 'tabs'" :class="['lp-tabs', p.layout === 'vertical' && 'is-vertical']">
        <div class="lp-tab-list" role="tablist">
            <button v-for="(item, index) in p.items || []" :key="index" type="button" role="tab" :aria-selected="activeTab === index" :class="['lp-tab', activeTab === index && 'is-active']" @click="activeTab = index">{{ item.title }}</button>
        </div>
        <div class="lp-tab-panel" role="tabpanel" v-html="(p.items || [])[activeTab]?.html || ''"></div>
    </div>

    <div v-else-if="type === 'counter'" ref="root" class="lp-counter">
        <div class="lp-counter-number">{{ counterText }}</div>
        <div v-if="p.label" class="lp-counter-label">{{ p.label }}</div>
    </div>

    <div v-else-if="type === 'countdown'" class="lp-countdown" role="timer">
        <template v-if="remaining > 0 || !endsAt">
            <div v-for="part in parts" :key="part.key" class="lp-cd-box" :style="{ background: p.boxBg }">
                <span class="lp-cd-num" :style="{ color: p.numberColor }">{{ endsAt ? part.value : "00" }}</span>
                <span class="lp-cd-label" :style="{ color: p.labelColor }">{{ part.label }}</span>
            </div>
        </template>
        <div v-else class="lp-cd-expired">{{ p.expiredText }}</div>
    </div>
</template>
