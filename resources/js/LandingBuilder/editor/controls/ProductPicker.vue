<script setup>
// Pick one or several real products from the store.
import { computed, ref, watch } from "vue";
import { Search, X } from "@lucide/vue";
import { get } from "../../core/api";
import { useEditor } from "../useEditor";

const props = defineProps({ modelValue: { type: [Number, Array, String, null], default: null }, multiple: { type: Boolean, default: false }, emptyLabel: { type: String, default: "Uses the page product" } });
const emit = defineEmits(["update:modelValue"]);
const editor = useEditor();
const term = ref("");
const results = ref([]);
const open = ref(false);
const known = ref({});
const ids = computed(() => (props.multiple ? (props.modelValue || []).map(Number) : Number(props.modelValue) ? [Number(props.modelValue)] : []));
const nameOf = (id) => known.value[id]?.name || editor.state.catalog?.products?.[id]?.name || `Product #${id}`;
let timer;
async function search() {
    try {
        results.value = await get(`/admin/landing-pages/products?search=${encodeURIComponent(term.value)}`);
        results.value.forEach((product) => { known.value[product.id] = product; });
    } catch {
        results.value = [];
    }
}
watch(term, () => {
    clearTimeout(timer);
    timer = setTimeout(search, 250);
});
watch(open, (value) => { if (value && !results.value.length) search(); });
function choose(product) {
    if (props.multiple) emit("update:modelValue", ids.value.includes(product.id) ? ids.value.filter((id) => id !== product.id) : [...ids.value, product.id]);
    else {
        emit("update:modelValue", product.id);
        open.value = false;
    }
}
const removeId = (id) => emit("update:modelValue", props.multiple ? ids.value.filter((item) => item !== id) : 0);
</script>

<template>
    <div class="ctl-product">
        <div class="ctl-chips">
            <span v-for="id in ids" :key="id" class="ctl-chip">{{ nameOf(id) }}<button type="button" :aria-label="`Remove ${nameOf(id)}`" @click="removeId(id)"><X :size="12" /></button></span>
            <span v-if="!ids.length" class="ctl-muted">{{ multiple ? "No products chosen" : emptyLabel }}</span>
        </div>
        <button type="button" class="ctl-btn" @click="open = !open">{{ open ? "Close" : multiple ? "Add / remove products" : ids.length ? "Change product" : "Choose product" }}</button>
        <div v-if="open" class="ctl-product-pop">
            <label class="ctl-search"><Search :size="14" /><input v-model="term" placeholder="Search name or SKU" /></label>
            <div class="ctl-product-list">
                <button v-for="product in results" :key="product.id" type="button" :class="{ on: ids.includes(product.id) }" @click="choose(product)">
                    <img v-if="product.image" :src="product.image" alt="" />
                    <span>{{ product.name }}<small>৳{{ product.price }}{{ product.available ? "" : " · not visible in store" }}</small></span>
                </button>
                <p v-if="!results.length" class="ctl-muted">No products found.</p>
            </div>
        </div>
    </div>
</template>
