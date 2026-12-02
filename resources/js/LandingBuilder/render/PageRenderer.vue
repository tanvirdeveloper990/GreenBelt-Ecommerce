<script setup>
// Renders a whole page: generated CSS + the node tree. Shared by the public page and the editor canvas.
import { computed } from "vue";
import NodeRenderer from "./NodeRenderer.vue";
import { buildCss, designCss } from "../core/css";
import { useLanding } from "./context";

const props = defineProps({ root: { type: Array, required: true }, design: { type: Object, default: null }, settings: { type: Object, default: () => ({}) } });
const lp = useLanding();
const css = computed(() => designCss(props.design, props.settings) + "\n" + buildCss(props.root, { breakpoints: props.settings?.breakpoints, components: lp.components || {}, editor: lp.mode === "edit" }));
</script>

<template>
    <div class="lp-root">
        <component :is="'style'" v-text="css"></component>
        <slot name="before" />
        <NodeRenderer v-for="node in root" :key="node.id" :node="node" />
        <slot />
    </div>
</template>
