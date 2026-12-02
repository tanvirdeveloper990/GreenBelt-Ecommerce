<script setup>
// One content control (text, select, image, product, repeater …), driven by the widget registry.
import { computed, ref } from "vue";
import { ChevronDown, ChevronUp, Copy, Plus, Trash2, Bold, Italic, Underline, Link2, List } from "@lucide/vue";
import MediaPicker from "../../../Components/MediaPicker.vue";
import ColorInput from "./ColorInput.vue";
import Dimension from "./Dimension.vue";
import IconPicker from "./IconPicker.vue";
import ProductPicker from "./ProductPicker.vue";
import { clone } from "../../core/schema";
import { useEditor } from "../useEditor";

defineOptions({ name: "ControlField" });
const props = defineProps({ control: { type: Object, required: true }, value: { default: undefined } });
const emit = defineEmits(["update"]);
const editor = useEditor();
const c = computed(() => props.control);
const set = (value) => emit("update", value);
const open = ref(0);

// Repeater
const items = computed(() => (Array.isArray(props.value) ? props.value : []));
function itemSet(index, key, value) {
    const list = clone(items.value);
    list[index][key] = value;
    set(list);
}
function addItem() { set([...clone(items.value), clone(c.value.add || {})]); open.value = items.value.length; }
function removeItem(index) { set(items.value.filter((_, i) => i !== index)); }
function copyItem(index) { const list = clone(items.value); list.splice(index + 1, 0, clone(list[index])); set(list); }
function moveItem(index, delta) {
    const list = clone(items.value);
    const target = index + delta;
    if (target < 0 || target >= list.length) return;
    [list[index], list[target]] = [list[target], list[index]];
    set(list);
    open.value = target;
}
const itemTitle = (item, index) => item.title || item.label || item.name || item.text || item.network || `Item ${index + 1}`;

// Rich text (simple visual editor in the panel)
const rich = ref(null);
function exec(command) {
    let value = null;
    if (command === "createLink") {
        value = window.prompt("Link URL", "https://");
        if (!value) return;
    }
    document.execCommand(command, false, value);
    set(rich.value.innerHTML);
}
const multi = computed(() => (Array.isArray(props.value) ? props.value : []));
function toggleMulti(option) {
    set(multi.value.includes(option) ? multi.value.filter((v) => v !== option) : [...multi.value, option]);
}
const localDate = computed(() => {
    if (!props.value) return "";
    const date = new Date(props.value);
    if (Number.isNaN(date.getTime())) return "";
    const pad = (n) => String(n).padStart(2, "0");
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
});
</script>

<template>
    <p v-if="c.type === 'note'" class="ctl-note">{{ c.text }}</p>

    <div v-else :class="['ctl-row', ['toggle'].includes(c.type) && 'is-inline']">
        <span v-if="c.label && c.type !== 'toggle'" class="ctl-label">{{ c.label }}</span>

        <input v-if="c.type === 'text'" class="ctl-input" :value="value ?? ''" :placeholder="c.placeholder" @input="set($event.target.value)" />
        <input v-else-if="c.type === 'url'" class="ctl-input" :value="value ?? ''" :placeholder="c.placeholder || 'https://, /path, #anchor, tel:'" @change="set($event.target.value.trim())" />
        <textarea v-else-if="c.type === 'textarea'" class="ctl-input" rows="3" :value="value ?? ''" @input="set($event.target.value)"></textarea>
        <textarea v-else-if="c.type === 'code'" class="ctl-input ctl-code" rows="8" spellcheck="false" :value="value ?? ''" @change="set($event.target.value)"></textarea>
        <input v-else-if="c.type === 'number'" class="ctl-input" type="number" :min="c.min" :max="c.max" :step="c.step || 1" :value="value ?? ''" @change="set($event.target.value === '' ? '' : Number($event.target.value))" />
        <div v-else-if="c.type === 'slider'" class="ctl-slider"><input type="range" :min="c.min ?? 0" :max="c.max ?? 100" :value="value ?? 0" @input="set(Number($event.target.value))" /><input class="ctl-input" type="number" :value="value ?? 0" @change="set(Number($event.target.value))" /></div>
        <select v-else-if="c.type === 'select'" class="ctl-input" :value="value" @change="set(typeof c.options[0][0] === 'number' ? Number($event.target.value) : $event.target.value)">
            <option v-for="[optionValue, optionLabel] in c.options" :key="optionValue" :value="optionValue">{{ optionLabel }}</option>
        </select>
        <div v-else-if="c.type === 'multiselect'" class="ctl-multi">
            <label v-for="[optionValue, optionLabel] in c.options" :key="optionValue"><input type="checkbox" :checked="multi.includes(optionValue)" @change="toggleMulti(optionValue)" />{{ optionLabel }}</label>
        </div>
        <label v-else-if="c.type === 'toggle'" class="ctl-toggle"><span>{{ c.label }}</span><input type="checkbox" :checked="!!value" @change="set($event.target.checked)" /><i></i></label>
        <ColorInput v-else-if="c.type === 'color'" :model-value="value || ''" @update:model-value="set" />
        <Dimension v-else-if="c.type === 'dimension'" :model-value="value || ''" @update:model-value="set" />
        <IconPicker v-else-if="c.type === 'icon'" :model-value="value || ''" @update:model-value="set" />
        <IconPicker v-else-if="c.type === 'brand'" :model-value="value || ''" brands @update:model-value="set" />
        <div v-else-if="c.type === 'image' || c.type === 'video'" class="ctl-media">
            <div v-if="value && c.type === 'image'" class="ctl-thumb" :style="{ backgroundImage: `url(${value})` }"></div>
            <input class="ctl-input" :value="value ?? ''" :placeholder="c.type === 'video' ? 'https://youtube.com/watch?v=…' : 'Image URL'" @change="set($event.target.value.trim())" />
            <MediaPicker :model-value="value || ''" :label="c.type === 'video' ? 'Choose video from media' : 'Choose from media library'" @update:model-value="set" />
        </div>
        <div v-else-if="c.type === 'images'" class="ctl-media">
            <div class="ctl-thumbs"><span v-for="(src, index) in value || []" :key="src + index" class="ctl-thumb small" :style="{ backgroundImage: `url(${src})` }"><button type="button" @click="set((value || []).filter((_, i) => i !== index))">×</button></span></div>
            <MediaPicker :model-value="value || []" multiple label="Choose images" @update:model-value="set" />
        </div>
        <ProductPicker v-else-if="c.type === 'product'" :model-value="value" @update:model-value="set" />
        <ProductPicker v-else-if="c.type === 'products'" :model-value="value || []" multiple @update:model-value="set" />
        <select v-else-if="c.type === 'category'" class="ctl-input" :value="value || 0" @change="set(Number($event.target.value))">
            <option :value="0">Choose a category</option>
            <option v-for="category in editor.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
        </select>
        <input v-else-if="c.type === 'datetime'" class="ctl-input" type="datetime-local" :value="localDate" @change="set($event.target.value ? new Date($event.target.value).toISOString() : '')" />
        <div v-else-if="c.type === 'rich'" class="ctl-rich">
            <div class="ctl-rich-bar">
                <button type="button" title="Bold" @mousedown.prevent="exec('bold')"><Bold :size="14" /></button>
                <button type="button" title="Italic" @mousedown.prevent="exec('italic')"><Italic :size="14" /></button>
                <button type="button" title="Underline" @mousedown.prevent="exec('underline')"><Underline :size="14" /></button>
                <button type="button" title="List" @mousedown.prevent="exec('insertUnorderedList')"><List :size="14" /></button>
                <button type="button" title="Link" @mousedown.prevent="exec('createLink')"><Link2 :size="14" /></button>
            </div>
            <div ref="rich" class="ctl-rich-area" contenteditable="true" @blur="set($event.target.innerHTML)" v-html="value"></div>
        </div>

        <div v-else-if="c.type === 'items'" class="ctl-items">
            <div v-for="(item, index) in items" :key="index" :class="['ctl-item', open === index && 'is-open']">
                <div class="ctl-item-head" @click="open = open === index ? -1 : index">
                    <strong>{{ itemTitle(item, index) }}</strong>
                    <span @click.stop>
                        <button type="button" title="Move up" @click="moveItem(index, -1)"><ChevronUp :size="13" /></button>
                        <button type="button" title="Move down" @click="moveItem(index, 1)"><ChevronDown :size="13" /></button>
                        <button type="button" title="Duplicate" @click="copyItem(index)"><Copy :size="13" /></button>
                        <button type="button" title="Remove" @click="removeItem(index)"><Trash2 :size="13" /></button>
                    </span>
                </div>
                <div v-if="open === index" class="ctl-item-body">
                    <ControlField v-for="field in c.fields" :key="field.key" :control="field" :value="item[field.key]" @update="itemSet(index, field.key, $event)" />
                </div>
            </div>
            <button type="button" class="ctl-btn" @click="addItem"><Plus :size="14" /> Add item</button>
        </div>

        <small v-if="c.help" class="ctl-help">{{ c.help }}</small>
    </div>
</template>
