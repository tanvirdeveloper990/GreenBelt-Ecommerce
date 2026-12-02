<script setup>
import { computed, ref } from "vue";
import { X } from "@lucide/vue";
import Icon from "../../render/Icon.vue";
import { brandNames, iconNames } from "../../core/icons";

const props = defineProps({ modelValue: { type: String, default: "" }, brands: { type: Boolean, default: false } });
const emit = defineEmits(["update:modelValue"]);
const open = ref(false);
const term = ref("");
const list = computed(() => (props.brands ? brandNames : iconNames).filter((name) => name.includes(term.value.toLowerCase())));
</script>

<template>
    <div class="ctl-icon">
        <button type="button" class="ctl-icon-btn" @click="open = !open"><Icon v-if="modelValue" :name="modelValue" :size="18" /><span>{{ modelValue || "None" }}</span></button>
        <button v-if="modelValue && !brands" type="button" class="ctl-mini" title="Remove icon" @click="emit('update:modelValue', '')"><X :size="14" /></button>
        <div v-if="open" class="ctl-pop ctl-icon-pop">
            <input v-model="term" class="ctl-input" placeholder="Search icons" />
            <div class="ctl-icon-grid">
                <button v-for="name in list" :key="name" type="button" :title="name" :class="{ on: name === modelValue }" @click="emit('update:modelValue', name); open = false"><Icon :name="name" :size="18" /></button>
            </div>
        </div>
    </div>
</template>
