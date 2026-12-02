<script setup>
// Four sides (top / right / bottom / left) with a link toggle to change them together.
import { computed, ref } from "vue";
import { Link2, Unlink2 } from "@lucide/vue";
import Dimension from "./Dimension.vue";

const props = defineProps({ values: { type: Object, required: true }, placeholders: { type: Object, default: () => ({}) }, keys: { type: Array, required: true }, labels: { type: Array, default: () => ["Top", "Right", "Bottom", "Left"] } });
const emit = defineEmits(["set"]);
const allSame = computed(() => props.keys.every((key) => (props.values[key] ?? "") === (props.values[props.keys[0]] ?? "")));
const linked = ref(allSame.value && !!props.values[props.keys[0]]);
function set(index, value) {
    if (linked.value) props.keys.forEach((key) => emit("set", key, value));
    else emit("set", props.keys[index], value);
}
</script>

<template>
    <div class="ctl-spacing">
        <div v-for="(key, index) in keys" :key="key" class="ctl-side">
            <Dimension :model-value="values[key] ?? ''" :placeholder="placeholders[key] ?? ''" @update:model-value="set(index, $event)" />
            <small>{{ labels[index] }}</small>
        </div>
        <button type="button" class="ctl-link" :class="{ on: linked }" :title="linked ? 'Linked: all sides change together' : 'Unlinked: change one side'" @click="linked = !linked"><Link2 v-if="linked" :size="15" /><Unlink2 v-else :size="15" /></button>
    </div>
</template>
