<script setup>
import { computed } from "vue";
import { brands, icons } from "../core/icons";
const props = defineProps({ name: { type: String, default: "" }, size: { type: [String, Number], default: undefined } });
const component = computed(() => icons[props.name]);
const brand = computed(() => brands[props.name]);
</script>
<template>
    <svg v-if="brand" viewBox="0 0 24 24" :width="size" :height="size" aria-hidden="true"><path :d="brand" /></svg>
    <component :is="component" v-else-if="component" :size="size" aria-hidden="true" />
</template>
