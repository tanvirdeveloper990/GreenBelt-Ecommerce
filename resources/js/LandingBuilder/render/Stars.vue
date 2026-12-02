<script setup>
import { computed } from "vue";
const props = defineProps({ rating: { type: Number, default: 5 }, max: { type: Number, default: 5 }, color: { type: String, default: "#f59e0b" }, size: { type: String, default: "18px" } });
const uid = Math.random().toString(36).slice(2, 8);
// Each star is filled 0–100% so ratings like 4.5 show half a star.
const stars = computed(() => Array.from({ length: Number(props.max) === 10 ? 10 : 5 }, (_, index) => Math.max(0, Math.min(1, Number(props.rating) - index)) * 100));
</script>
<template>
    <span class="lp-stars" :aria-label="`${rating} out of ${max}`" role="img">
        <svg v-for="(fill, index) in stars" :key="index" viewBox="0 0 24 24" :style="{ width: size, height: size }" aria-hidden="true">
            <defs><linearGradient :id="`lps-${uid}-${index}`"><stop :offset="fill + '%'" :stop-color="color" /><stop :offset="fill + '%'" stop-color="#d1d5db" /></linearGradient></defs>
            <path :fill="`url(#lps-${uid}-${index})`" d="M12 2.5l2.94 5.96 6.56.95-4.75 4.63 1.12 6.53L12 17.5l-5.87 3.07 1.12-6.53L2.5 9.41l6.56-.95z" />
        </svg>
    </span>
</template>
