<script setup>
// Number + unit input (px, %, em, rem, vw, vh, auto). Empty means "inherit / default".
import { computed } from "vue";
const props = defineProps({ modelValue: { type: [String, Number], default: "" }, placeholder: { type: [String, Number], default: "" }, units: { type: Array, default: () => ["px", "%", "em", "rem", "vw", "vh", "auto"] }, step: { type: Number, default: 1 } });
const emit = defineEmits(["update:modelValue"]);
const parsed = computed(() => {
    const text = String(props.modelValue ?? "").trim();
    if (text === "auto") return { number: "", unit: "auto" };
    const match = text.match(/^(-?\d*\.?\d+)\s*(px|%|em|rem|vw|vh|deg|ms|fr)?$/);
    if (match) return { number: match[1], unit: match[2] || props.units[0] };
    return { number: text, unit: text ? "custom" : props.units[0] };
});
const placeholderNumber = computed(() => String(props.placeholder ?? "").replace(/(px|%|em|rem|vw|vh)$/, ""));
function setNumber(value) {
    const text = String(value).trim();
    if (text === "") return emit("update:modelValue", "");
    if (/^-?\d*\.?\d+$/.test(text)) {
        const unit = parsed.value.unit === "auto" || parsed.value.unit === "custom" ? props.units[0] : parsed.value.unit;
        return emit("update:modelValue", unit === "" ? text : text + unit);
    }
    emit("update:modelValue", text); // calc(), clamp(), var() …
}
function setUnit(unit) {
    if (unit === "auto") return emit("update:modelValue", "auto");
    const number = /^-?\d*\.?\d+$/.test(parsed.value.number) ? parsed.value.number : "";
    emit("update:modelValue", number ? number + unit : "");
}
function nudge(event) {
    if (!["ArrowUp", "ArrowDown"].includes(event.key)) return;
    event.preventDefault();
    const base = Number(parsed.value.number || placeholderNumber.value || 0) || 0;
    const delta = (event.shiftKey ? 10 : 1) * props.step * (event.key === "ArrowUp" ? 1 : -1);
    setNumber(String(Math.round((base + delta) * 100) / 100));
}
</script>

<template>
    <div class="ctl-dim">
        <input :value="parsed.unit === 'auto' ? '' : parsed.number" :placeholder="parsed.unit === 'auto' ? 'auto' : placeholderNumber || '—'" :disabled="parsed.unit === 'auto'" @change="setNumber($event.target.value)" @keydown="nudge" />
        <select v-if="units.length > 1" :value="parsed.unit" aria-label="Unit" @change="setUnit($event.target.value)">
            <option v-for="unit in units" :key="unit" :value="unit">{{ unit || "—" }}</option>
            <option v-if="parsed.unit === 'custom'" value="custom">css</option>
        </select>
    </div>
</template>
