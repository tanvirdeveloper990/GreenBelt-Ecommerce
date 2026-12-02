<script setup>
// Renders one node of the design tree (and its children). Same component on the
// public page and inside the editor canvas.
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { useLanding } from "./context";
import { nodeClass } from "../core/css";
import { isContainer } from "../core/schema";
import { widgetComponents } from "./registry";

defineOptions({ name: "NodeRenderer" });
const props = defineProps({ node: { type: Object, required: true }, inGlobal: { type: Boolean, default: false } });
const lp = useLanding();
const el = ref(null);
const editing = computed(() => lp.mode === "edit");
const isBox = computed(() => isContainer(props.node));
const component = computed(() => widgetComponents[props.node.type] || widgetComponents.unknown);
const global = computed(() => (props.node.type === "global" ? lp.components?.[props.node.props?.componentId] : null));
const visible = computed(() => editing.value || !props.node.hidden);
const desktop = computed(() => props.node.style?.desktop || {});
const hasBg = computed(() => !!(desktop.value.bgVideo || desktop.value.bgOverlayColor));
const anim = computed(() => props.node.advanced?.animation || "");

const classes = computed(() => [
    isBox.value ? (props.node.type === "section" ? "lp-section" : "lp-container") : "lp-el",
    "lp-w-" + props.node.type,
    nodeClass(props.node.id),
    props.node.advanced?.cssClass,
    hasBg.value && "lp-has-bg",
    props.node.advanced?.link && !editing.value && "lp-link-wrap",
    editing.value && props.node.hidden && "lp-editor-hidden",
    anim.value && !editing.value && "lp-anim-wait",
]);
const attrs = computed(() => ({
    class: classes.value,
    id: props.node.advanced?.cssId || undefined,
    ...(editing.value && !props.inGlobal ? { "data-lp-id": props.node.id, "data-lp-type": props.node.type } : {}),
    ...(anim.value ? { "data-anim": anim.value } : {}),
    style: anim.value ? { animationDuration: (props.node.advanced.animationDuration || 900) + "ms", animationDelay: (props.node.advanced.animationDelay || 0) + "ms" } : undefined,
}));

function onClick(event) {
    const link = props.node.advanced?.link;
    if (!link || editing.value || event.target.closest("a, button, input, select, textarea, label")) return;
    if (link.startsWith("#")) document.getElementById(link.slice(1))?.scrollIntoView({ behavior: "smooth" });
    else window.location.assign(link);
}

let observer;
onMounted(() => {
    if (!anim.value || editing.value) return;
    const target = el.value?.$el || el.value;
    if (!(target instanceof Element)) return;
    observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.remove("lp-anim-wait");
            entry.target.classList.add("lp-anim-in", "a-" + anim.value);
            observer.disconnect();
        }
    }, { threshold: 0.12 });
    observer.observe(target);
});
onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <template v-if="visible">
        <!-- Section / container -->
        <component :is="node.props?.tag || (node.type === 'section' ? 'section' : 'div')" v-if="isBox" ref="el" v-bind="attrs" @click="onClick">
            <video v-if="desktop.bgVideo" class="lp-bg-video" :src="desktop.bgVideo" autoplay muted loop playsinline aria-hidden="true"></video>
            <div v-if="hasBg" class="lp-overlay" aria-hidden="true"></div>
            <div v-if="node.props?.boxed" class="lp-inner">
                <NodeRenderer v-for="child in node.children" :key="child.id" :node="child" :in-global="inGlobal" />
                <div v-if="editing && !inGlobal && !node.children?.length" class="lp-empty-drop" data-lp-empty="1">Drop elements here</div>
            </div>
            <template v-else>
                <NodeRenderer v-for="child in node.children" :key="child.id" :node="child" :in-global="inGlobal" />
                <div v-if="editing && !inGlobal && !node.children?.length" class="lp-empty-drop" data-lp-empty="1">Drop elements here</div>
            </template>
        </component>

        <!-- Global component -->
        <div v-else-if="node.type === 'global'" ref="el" v-bind="attrs" class="lp-global">
            <NodeRenderer v-if="global" :node="global" :in-global="true" />
            <div v-else-if="editing" class="lp-placeholder">This global component was deleted.</div>
        </div>

        <!-- Widget -->
        <component :is="component" v-else ref="el" :node="node" v-bind="attrs" @click="onClick" />
    </template>
</template>
