<script setup>
import { computed } from "vue";
import { useLanding } from "../context";
import Icon from "../Icon.vue";
import Stars from "../Stars.vue";

const props = defineProps({ node: { type: Object, required: true } });
const lp = useLanding();
const p = computed(() => props.node.props || {});
const type = computed(() => props.node.type);

const cards = computed(() => {
    const fromReviews = type.value === "product-reviews" || (type.value === "testimonial" && p.value.source === "reviews");
    if (fromReviews) {
        return (lp.catalog?.reviews || []).slice(0, Number(p.value.limit) || 6).map((review) => ({ name: review.name, role: "", text: review.text, avatar: review.image, rating: review.star }));
    }
    return p.value.items || [];
});
const initials = (name) => String(name || "?").trim().split(/\s+/).map((part) => part[0]).slice(0, 2).join("").toUpperCase();

const brandColors = { facebook: "#1877f2", instagram: "#e4405f", youtube: "#ff0000", tiktok: "#000000", whatsapp: "#25d366", messenger: "#0084ff", x: "#000000", linkedin: "#0a66c2", telegram: "#26a5e4" };
const radius = computed(() => ({ circle: "50%", rounded: "10px", square: "0" }[p.value.shape] || "50%"));
</script>

<template>
    <div v-if="type === 'social-icons'" class="lp-social">
        <a v-for="(item, index) in p.items || []" :key="index" :href="item.url || '#'" target="_blank" rel="noopener noreferrer" :aria-label="item.network"
            :style="{ width: p.iconBox || '40px', height: p.iconBox || '40px', borderRadius: radius, background: p.colorMode === 'custom' ? p.color : brandColors[item.network] || '#334155' }"
            @click="lp.mode === 'edit' && $event.preventDefault()"><Icon :name="item.network" /></a>
    </div>

    <div v-else :class="['lp-cards', p.layout === 'slider' && 'is-slider']">
        <article v-for="(card, index) in cards" :key="index" class="lp-card">
            <Stars v-if="card.rating" :rating="Number(card.rating)" size="16px" />
            <p class="lp-card-text">“{{ card.text }}”</p>
            <div class="lp-card-person">
                <img v-if="card.avatar" class="lp-avatar" :src="card.avatar" :alt="card.name" loading="lazy" />
                <span v-else class="lp-avatar">{{ initials(card.name) }}</span>
                <span><strong>{{ card.name }}</strong><small v-if="card.role">{{ card.role }}</small></span>
            </div>
        </article>
        <div v-if="!cards.length" class="lp-placeholder" style="grid-column:1/-1">{{ lp.mode === 'edit' ? 'No customer reviews yet. Add them in Customers → Customer reviews.' : '' }}</div>
    </div>
</template>
