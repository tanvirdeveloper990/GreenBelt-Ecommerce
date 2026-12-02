<script setup>
// Colour picker with the global design colours as one-click swatches (stored as CSS variables).
import { computed, ref } from "vue";
import { Globe2, X } from "@lucide/vue";
import { useEditor } from "../useEditor";

const props = defineProps({ modelValue: { type: String, default: "" }, placeholder: { type: String, default: "" } });
const emit = defineEmits(["update:modelValue"]);
const editor = useEditor();
const open = ref(false);
const colors = computed(() => editor?.state.design?.colors || []);
const globalOf = (value) => colors.value.find((c) => value === `var(--lp-color-${c.key})`);
const globalMatch = computed(() => globalOf(props.modelValue));
const resolved = computed(() => {
    const value = props.modelValue || props.placeholder;
    return globalOf(value)?.value || value;
});
const hex = computed(() => {
    const value = String(resolved.value || "");
    if (/^#[0-9a-f]{6}$/i.test(value)) return value;
    if (/^#[0-9a-f]{3}$/i.test(value)) return "#" + value.slice(1).split("").map((c) => c + c).join("");
    return "#000000";
});
</script>

<template>
    <div class="ctl-color">
        <label class="ctl-swatch" :class="{ empty: !resolved }" :style="{ background: resolved || 'transparent' }"><input type="color" :value="hex" @input="emit('update:modelValue', $event.target.value)" /></label>
        <input class="ctl-color-text" :value="globalMatch ? '● ' + globalMatch.name : modelValue" :placeholder="placeholder ? (globalOf(placeholder)?.name || placeholder) : 'none'" :readonly="!!globalMatch" @change="emit('update:modelValue', $event.target.value.trim())" />
        <button type="button" class="ctl-mini" :class="{ on: globalMatch }" title="Global colors" @click="open = !open"><Globe2 :size="14" /></button>
        <button v-if="modelValue" type="button" class="ctl-mini" title="Clear" @click="emit('update:modelValue', '')"><X :size="14" /></button>
        <div v-if="open" class="ctl-pop" @mouseleave="open = false">
            <button v-for="color in colors" :key="color.key" type="button" class="ctl-global" @click="emit('update:modelValue', `var(--lp-color-${color.key})`); open = false"><i :style="{ background: color.value }"></i>{{ color.name }}</button>
            <button type="button" class="ctl-global" @click="emit('update:modelValue', 'transparent'); open = false"><i class="transparent"></i>Transparent</button>
        </div>
    </div>
</template>
