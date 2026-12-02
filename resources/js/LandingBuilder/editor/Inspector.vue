<script setup>
// Right panel: Content / Style / Advanced settings for the selected element.
import { computed, ref } from "vue";
import { ChevronDown, Component as ComponentIcon, Laptop, Lock, Monitor, MousePointer2, Pencil, RotateCcw, Smartphone, Tablet, Unlink, Unlock } from "@lucide/vue";
import ControlField from "./controls/ControlField.vue";
import ColorInput from "./controls/ColorInput.vue";
import Dimension from "./controls/Dimension.vue";
import SpacingBox from "./controls/SpacingBox.vue";
import MediaPicker from "../../Components/MediaPicker.vue";
import { definitionOf, getPath } from "../core/widgets";
import { DEVICES, DEVICE_LABELS, isContainer, resolvedStyle } from "../core/schema";
import { useEditor } from "./useEditor";

const editor = useEditor();
const { state } = editor;
const node = computed(() => editor.selectedNode.value);
const def = computed(() => (node.value ? definitionOf(node.value.type) : null));
const locked = computed(() => node.value && editor.isLocked(node.value.id));
const box = computed(() => isContainer(node.value));
const controls = computed(() => (def.value?.controls || []).filter((control) => !control.when || control.when(node.value.props || {})));
const openGroups = ref({ layout: true, size: true, spacing: true });
const toggleGroup = (key) => { openGroups.value[key] = !openGroups.value[key]; };
const deviceIcons = { desktop: Monitor, laptop: Laptop, tablet: Tablet, mobileLandscape: Smartphone, mobile: Smartphone };

const bucket = computed(() => (state.styleState === "hover" ? "hover" : state.device));
const styleOf = computed(() => node.value?.style?.[bucket.value] || {});
const sv = (key) => styleOf.value[key] ?? "";
const ph = (key) => {
    if (!node.value) return "";
    if (state.styleState === "hover") return node.value.style?.desktop?.[key] ?? "";
    const own = node.value.style?.[state.device]?.[key];
    if (own !== undefined) return "";
    return resolvedStyle(node.value, state.device, key).value ?? "";
};
const placeholders = (keys) => Object.fromEntries(keys.map((key) => [key, ph(key)]));
const setS = (key, value) => !locked.value && editor.setStyle(node.value.id, key, value);
const isSetHere = (keys) => keys.some((key) => styleOf.value[key] !== undefined);
function resetGroup(keys) {
    keys.forEach((key) => editor.setStyle(node.value.id, key, ""));
}
const groupKeys = {
    layout: ["display", "flexDirection", "flexWrap", "justifyContent", "alignItems", "alignContent", "gap", "rowGap", "columnGap", "gridColumns", "gridRows", "alignSelf", "flexGrow", "flexShrink", "flexBasis", "order", "position", "top", "right", "bottom", "left", "zIndex", "overflow"],
    size: ["width", "minWidth", "maxWidth", "height", "minHeight", "maxHeight", "aspectRatio", "objectFit"],
    spacing: ["paddingTop", "paddingRight", "paddingBottom", "paddingLeft", "marginTop", "marginRight", "marginBottom", "marginLeft"],
    typography: ["fontFamily", "fontSize", "fontWeight", "fontStyle", "color", "textAlign", "textTransform", "textDecoration", "lineHeight", "letterSpacing", "wordSpacing", "textShadow"],
    background: ["bgType", "bgColor", "bgGradientType", "bgGradientAngle", "bgGradientFrom", "bgGradientTo", "bgGradientFromStop", "bgGradientToStop", "bgImage", "bgPosition", "bgSize", "bgRepeat", "bgAttachment", "bgVideo", "bgOverlayColor", "bgOverlayOpacity", "bgLayerGradient"],
    border: ["borderStyle", "borderWidth", "borderTopWidth", "borderRightWidth", "borderBottomWidth", "borderLeftWidth", "borderColor", "radiusTopLeft", "radiusTopRight", "radiusBottomRight", "radiusBottomLeft", "outlineStyle", "outlineWidth", "outlineColor", "outlineOffset"],
    shadow: ["shadowX", "shadowY", "shadowBlur", "shadowSpread", "shadowColor", "shadowInset"],
    effects: ["opacity", "translateX", "translateY", "rotate", "scale", "skewX", "blur", "brightness", "contrast", "saturate", "grayscale", "transitionDuration", "cursor", "iconSize", "iconColor", "accentColor"],
};
const groups = [["layout", "Layout"], ["size", "Size"], ["spacing", "Spacing"], ["typography", "Typography"], ["background", "Background"], ["border", "Border & corners"], ["shadow", "Box shadow"], ["effects", "Effects & transform"]];
const display = computed(() => sv("display") || ph("display") || (box.value ? "flex" : ""));
const bgType = computed(() => sv("bgType") || ph("bgType") || "");
const fonts = computed(() => {
    const design = state.design?.fonts || {};
    const list = ["", "var(--lp-font-heading)", "var(--lp-font-body)", "Hind Siliguri", "Noto Sans Bengali", "Baloo Da 2", "Anek Bangla", "Inter", "Poppins", "Roboto", "Open Sans", "Montserrat", "Lato", "Playfair Display", "Oswald", "Raleway", "Figtree", "DM Sans", "Cormorant Garamond", ...(state.settings?.fonts || []), ...(state.settings?.customFonts || []).map((f) => f.family)];
    return [...new Set(list)].map((value) => [value, value === "" ? "Default" : value === "var(--lp-font-heading)" ? `Global heading (${design.heading})` : value === "var(--lp-font-body)" ? `Global body (${design.body})` : value]);
});
const animations = [["", "None"], ["fadeIn", "Fade in"], ["fadeInUp", "Fade in up"], ["fadeInDown", "Fade in down"], ["fadeInLeft", "Fade in left"], ["fadeInRight", "Fade in right"], ["zoomIn", "Zoom in"], ["zoomOut", "Zoom out"], ["slideInUp", "Slide in up"], ["bounceIn", "Bounce in"], ["flipInX", "Flip in"], ["pulse", "Pulse (loop)"]];
const adv = computed(() => node.value?.advanced || {});
const setA = (key, value) => !locked.value && editor.setAdvanced(node.value.id, key, value);
function toggleHide(device) {
    const list = adv.value.hideOn || [];
    setA("hideOn", list.includes(device) ? list.filter((d) => d !== device) : [...list, device]);
}
const setP = (key, value) => !locked.value && editor.setProp(node.value.id, key, value);
const componentName = computed(() => state.componentList.find((c) => c.id === node.value?.props?.componentId)?.name || "Global component");
function rename(value) {
    const name = String(value || "").trim();
    editor.update(node.value.id, (n) => {
        if (name) n.name = name;
        else delete n.name;
    }, "Rename", false);
}
const multiple = computed(() => state.selected.length > 1);
</script>

<template>
    <div v-if="!node" class="in-empty">
        <MousePointer2 :size="28" />
        <strong>Nothing selected</strong>
        <p>Click an element on the canvas to edit it, or drag a new one from the left.</p>
        <button type="button" class="ctl-btn" @click="state.modal = 'settings'">Page settings</button>
        <button type="button" class="ctl-btn" @click="state.modal = 'design'">Global design system</button>
    </div>

    <div v-else class="in">
        <header class="in-head">
            <div>
                <small>{{ multiple ? `${state.selected.length} selected · editing first` : "Editing" }}</small>
                <strong>{{ node.name || def.label }}</strong>
            </div>
            <button type="button" class="in-lock" :class="{ on: node.locked }" :title="node.locked ? 'Unlock' : 'Lock'" @click="editor.toggleFlag(node.id, 'locked')"><Lock v-if="node.locked" :size="15" /><Unlock v-else :size="15" /></button>
        </header>
        <div v-if="locked" class="in-locked"><Lock :size="14" /> This element (or a parent) is locked. Unlock it to make changes.</div>

        <div class="in-tabs">
            <button :class="{ active: state.inspectorTab === 'content' }" @click="state.inspectorTab = 'content'">Content</button>
            <button :class="{ active: state.inspectorTab === 'style' }" @click="state.inspectorTab = 'style'">Style</button>
            <button :class="{ active: state.inspectorTab === 'advanced' }" @click="state.inspectorTab = 'advanced'">Advanced</button>
        </div>

        <div class="in-body" :class="{ 'is-locked': locked }">
            <!-- CONTENT -->
            <template v-if="state.inspectorTab === 'content'">
                <div v-if="node.type === 'global'" class="in-global">
                    <ComponentIcon :size="22" />
                    <strong>{{ componentName }}</strong>
                    <p>This is a global component. Editing it changes every page that uses it.</p>
                    <button type="button" class="ctl-btn primary" @click="editor.editGlobal(node.id)"><Pencil :size="14" /> Edit global component</button>
                    <button type="button" class="ctl-btn" @click="editor.unlinkGlobal(node.id)"><Unlink :size="14" /> Unlink (make a local copy)</button>
                </div>
                <ControlField v-for="control in controls" :key="control.key || control.text" :control="control" :value="control.key ? getPath(node.props, control.key) : undefined" @update="setP(control.key, $event)" />
                <p v-if="!controls.length && node.type !== 'global'" class="ctl-note">This element has no content options. Use the Style tab.</p>
            </template>

            <!-- STYLE -->
            <template v-else-if="state.inspectorTab === 'style'">
                <div class="in-devices">
                    <button v-for="device in DEVICES" :key="device" type="button" :class="{ active: state.device === device && state.styleState === 'normal' }" :title="DEVICE_LABELS[device]" @click="state.device = device; state.styleState = 'normal'">
                        <component :is="deviceIcons[device]" :size="15" :style="device === 'mobileLandscape' ? 'transform:rotate(90deg)' : ''" />
                    </button>
                    <button type="button" :class="['in-hover', { active: state.styleState === 'hover' }]" title="Hover state" @click="state.styleState = state.styleState === 'hover' ? 'normal' : 'hover'">Hover</button>
                </div>
                <p class="in-scope">{{ state.styleState === "hover" ? "Editing the hover style (all devices)." : state.device === "desktop" ? "Desktop styles apply to every device unless a smaller device overrides them." : `Changes apply to ${DEVICE_LABELS[state.device]} and smaller. Grey values come from larger devices.` }}</p>

                <section v-for="[key, title] in groups" :key="key" class="in-group">
                    <button type="button" class="in-group-head" @click="toggleGroup(key)">
                        <span>{{ title }}<i v-if="isSetHere(groupKeys[key])" class="in-dot" title="Has values on this device"></i></span>
                        <span><RotateCcw v-if="isSetHere(groupKeys[key])" :size="13" title="Reset" @click.stop="resetGroup(groupKeys[key])" /><ChevronDown :size="15" :class="{ turned: !openGroups[key] }" /></span>
                    </button>
                    <div v-if="openGroups[key]" class="in-group-body">
                        <!-- Layout -->
                        <template v-if="key === 'layout'">
                            <div class="ctl-row"><span class="ctl-label">Display</span>
                                <div class="ctl-seg"><button v-for="[v, l] in [['flex', 'Flex'], ['grid', 'Grid'], ['block', 'Block'], ['inline-block', 'Inline'], ['none', 'Hidden']]" :key="v" type="button" :class="{ on: display === v }" @click="setS('display', v)">{{ l }}</button></div>
                            </div>
                            <template v-if="display === 'flex'">
                                <div class="ctl-row"><span class="ctl-label">Direction</span>
                                    <div class="ctl-seg"><button v-for="[v, l] in [['column', '↓ Vertical'], ['row', '→ Horizontal'], ['column-reverse', '↑'], ['row-reverse', '←']]" :key="v" type="button" :class="{ on: (sv('flexDirection') || ph('flexDirection') || (box ? 'column' : 'row')) === v }" @click="setS('flexDirection', v)">{{ l }}</button></div>
                                </div>
                                <div class="ctl-grid2">
                                    <label class="ctl-row"><span class="ctl-label">Justify</span><select class="ctl-input" :value="sv('justifyContent')" @change="setS('justifyContent', $event.target.value)"><option value="">{{ ph('justifyContent') || "Default" }}</option><option v-for="v in ['flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly']" :key="v" :value="v">{{ v }}</option></select></label>
                                    <label class="ctl-row"><span class="ctl-label">Align items</span><select class="ctl-input" :value="sv('alignItems')" @change="setS('alignItems', $event.target.value)"><option value="">{{ ph('alignItems') || "Default" }}</option><option v-for="v in ['stretch', 'flex-start', 'center', 'flex-end', 'baseline']" :key="v" :value="v">{{ v }}</option></select></label>
                                    <label class="ctl-row"><span class="ctl-label">Wrap</span><select class="ctl-input" :value="sv('flexWrap')" @change="setS('flexWrap', $event.target.value)"><option value="">{{ ph('flexWrap') || "Default" }}</option><option value="nowrap">No wrap</option><option value="wrap">Wrap</option></select></label>
                                    <label class="ctl-row"><span class="ctl-label">Align content</span><select class="ctl-input" :value="sv('alignContent')" @change="setS('alignContent', $event.target.value)"><option value="">{{ ph('alignContent') || "Default" }}</option><option v-for="v in ['flex-start', 'center', 'flex-end', 'space-between', 'stretch']" :key="v" :value="v">{{ v }}</option></select></label>
                                </div>
                            </template>
                            <div v-if="display === 'grid'" class="ctl-grid2">
                                <label class="ctl-row"><span class="ctl-label">Columns</span><input class="ctl-input" :value="sv('gridColumns')" :placeholder="ph('gridColumns') || '3 or 1fr 2fr'" @change="setS('gridColumns', $event.target.value.trim())" /></label>
                                <label class="ctl-row"><span class="ctl-label">Rows</span><input class="ctl-input" :value="sv('gridRows')" :placeholder="ph('gridRows') || 'auto'" @change="setS('gridRows', $event.target.value.trim())" /></label>
                                <label class="ctl-row"><span class="ctl-label">Justify items</span><select class="ctl-input" :value="sv('justifyContent')" @change="setS('justifyContent', $event.target.value)"><option value="">Default</option><option v-for="v in ['start', 'center', 'end', 'space-between']" :key="v" :value="v">{{ v }}</option></select></label>
                                <label class="ctl-row"><span class="ctl-label">Align items</span><select class="ctl-input" :value="sv('alignItems')" @change="setS('alignItems', $event.target.value)"><option value="">Default</option><option v-for="v in ['stretch', 'start', 'center', 'end']" :key="v" :value="v">{{ v }}</option></select></label>
                            </div>
                            <div v-if="display === 'flex' || display === 'grid' || ['product-collection', 'product-categories', 'testimonial', 'product-reviews', 'gallery', 'site-footer', 'social-icons', 'icon-list', 'countdown', 'icon-box', 'image-box'].includes(node.type)" class="ctl-grid3">
                                <label class="ctl-row"><span class="ctl-label">Gap</span><Dimension :model-value="sv('gap')" :placeholder="ph('gap')" @update:model-value="setS('gap', $event)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Row gap</span><Dimension :model-value="sv('rowGap')" :placeholder="ph('rowGap')" @update:model-value="setS('rowGap', $event)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Column gap</span><Dimension :model-value="sv('columnGap')" :placeholder="ph('columnGap')" @update:model-value="setS('columnGap', $event)" /></label>
                            </div>
                            <label v-if="['product-collection', 'product-categories', 'testimonial', 'product-reviews', 'gallery', 'site-footer'].includes(node.type)" class="ctl-row"><span class="ctl-label">Columns</span><input class="ctl-input" type="number" min="1" max="8" :value="sv('gridColumns')" :placeholder="ph('gridColumns')" @change="setS('gridColumns', $event.target.value)" /></label>
                            <p class="ctl-sub">Position inside parent</p>
                            <div class="ctl-grid2">
                                <label class="ctl-row"><span class="ctl-label">Align self</span><select class="ctl-input" :value="sv('alignSelf')" @change="setS('alignSelf', $event.target.value)"><option value="">{{ ph('alignSelf') || "Default" }}</option><option v-for="v in ['auto', 'flex-start', 'center', 'flex-end', 'stretch']" :key="v" :value="v">{{ v }}</option></select></label>
                                <label class="ctl-row"><span class="ctl-label">Order</span><input class="ctl-input" type="number" :value="sv('order')" :placeholder="ph('order')" @change="setS('order', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Grow</span><input class="ctl-input" type="number" min="0" :value="sv('flexGrow')" :placeholder="ph('flexGrow')" @change="setS('flexGrow', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Shrink</span><input class="ctl-input" type="number" min="0" :value="sv('flexShrink')" :placeholder="ph('flexShrink')" @change="setS('flexShrink', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Basis</span><Dimension :model-value="sv('flexBasis')" :placeholder="ph('flexBasis')" @update:model-value="setS('flexBasis', $event)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Overflow</span><select class="ctl-input" :value="sv('overflow')" @change="setS('overflow', $event.target.value)"><option value="">{{ ph('overflow') || "Default" }}</option><option v-for="v in ['visible', 'hidden', 'auto', 'clip']" :key="v" :value="v">{{ v }}</option></select></label>
                                <label class="ctl-row"><span class="ctl-label">Position</span><select class="ctl-input" :value="sv('position')" @change="setS('position', $event.target.value)"><option value="">{{ ph('position') || "Default" }}</option><option v-for="v in ['static', 'relative', 'absolute', 'fixed', 'sticky']" :key="v" :value="v">{{ v }}</option></select></label>
                                <label class="ctl-row"><span class="ctl-label">Z-index</span><input class="ctl-input" type="number" :value="sv('zIndex')" :placeholder="ph('zIndex')" @change="setS('zIndex', $event.target.value)" /></label>
                            </div>
                            <SpacingBox v-if="(sv('position') || ph('position')) && !['static', ''].includes(sv('position') || ph('position'))" :values="styleOf" :placeholders="placeholders(['top', 'right', 'bottom', 'left'])" :keys="['top', 'right', 'bottom', 'left']" @set="setS" />
                        </template>

                        <!-- Size -->
                        <template v-else-if="key === 'size'">
                            <div class="ctl-grid2">
                                <label v-for="[k, l] in [['width', 'Width'], ['height', 'Height'], ['minWidth', 'Min width'], ['minHeight', 'Min height'], ['maxWidth', 'Max width'], ['maxHeight', 'Max height']]" :key="k" class="ctl-row"><span class="ctl-label">{{ l }}</span><Dimension :model-value="sv(k)" :placeholder="ph(k)" @update:model-value="setS(k, $event)" /></label>
                            </div>
                            <div class="ctl-quick"><button type="button" @click="setS('width', '100%')">Full width</button><button type="button" @click="setS('width', 'auto')">Auto</button><button type="button" @click="setS('minHeight', '100vh')">Full screen height</button></div>
                            <div class="ctl-grid2">
                                <label class="ctl-row"><span class="ctl-label">Aspect ratio</span><select class="ctl-input" :value="sv('aspectRatio')" @change="setS('aspectRatio', $event.target.value)"><option value="">{{ ph('aspectRatio') || "Auto" }}</option><option v-for="v in ['1 / 1', '4 / 3', '3 / 4', '16 / 9', '9 / 16', '21 / 9', '3 / 2']" :key="v" :value="v">{{ v }}</option></select></label>
                                <label v-if="['image', 'gallery', 'video'].includes(node.type)" class="ctl-row"><span class="ctl-label">Image fit</span><select class="ctl-input" :value="sv('objectFit')" @change="setS('objectFit', $event.target.value)"><option value="">{{ ph('objectFit') || "Cover" }}</option><option v-for="v in ['cover', 'contain', 'fill', 'none']" :key="v" :value="v">{{ v }}</option></select></label>
                            </div>
                        </template>

                        <!-- Spacing -->
                        <template v-else-if="key === 'spacing'">
                            <span class="ctl-label">Padding (inside)</span>
                            <SpacingBox :key="'p' + node.id + bucket" :values="styleOf" :placeholders="placeholders(['paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft'])" :keys="['paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft']" @set="setS" />
                            <span class="ctl-label">Margin (outside)</span>
                            <SpacingBox :key="'m' + node.id + bucket" :values="styleOf" :placeholders="placeholders(['marginTop', 'marginRight', 'marginBottom', 'marginLeft'])" :keys="['marginTop', 'marginRight', 'marginBottom', 'marginLeft']" @set="setS" />
                            <div class="ctl-quick"><button type="button" @click="setS('marginLeft', 'auto'); setS('marginRight', 'auto')">Center horizontally</button></div>
                        </template>

                        <!-- Typography -->
                        <template v-else-if="key === 'typography'">
                            <label class="ctl-row"><span class="ctl-label">Font family</span><select class="ctl-input" :value="sv('fontFamily')" @change="setS('fontFamily', $event.target.value)"><option v-for="[v, l] in fonts" :key="v" :value="v">{{ v === '' && ph('fontFamily') ? ph('fontFamily') : l }}</option></select></label>
                            <div class="ctl-grid2">
                                <label class="ctl-row"><span class="ctl-label">Size</span><Dimension :model-value="sv('fontSize')" :placeholder="ph('fontSize')" @update:model-value="setS('fontSize', $event)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Weight</span><select class="ctl-input" :value="sv('fontWeight')" @change="setS('fontWeight', $event.target.value)"><option value="">{{ ph('fontWeight') || "Default" }}</option><option v-for="v in ['300', '400', '500', '600', '700', '800', '900']" :key="v" :value="v">{{ v }}</option></select></label>
                                <label class="ctl-row"><span class="ctl-label">Line height</span><input class="ctl-input" :value="sv('lineHeight')" :placeholder="ph('lineHeight') || '1.5'" @change="setS('lineHeight', $event.target.value.trim())" /></label>
                                <label class="ctl-row"><span class="ctl-label">Letter spacing</span><Dimension :model-value="sv('letterSpacing')" :placeholder="ph('letterSpacing')" @update:model-value="setS('letterSpacing', $event)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Word spacing</span><Dimension :model-value="sv('wordSpacing')" :placeholder="ph('wordSpacing')" @update:model-value="setS('wordSpacing', $event)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Style</span><select class="ctl-input" :value="sv('fontStyle')" @change="setS('fontStyle', $event.target.value)"><option value="">{{ ph('fontStyle') || "Default" }}</option><option value="normal">Normal</option><option value="italic">Italic</option></select></label>
                                <label class="ctl-row"><span class="ctl-label">Transform</span><select class="ctl-input" :value="sv('textTransform')" @change="setS('textTransform', $event.target.value)"><option value="">{{ ph('textTransform') || "Default" }}</option><option v-for="v in ['none', 'uppercase', 'lowercase', 'capitalize']" :key="v" :value="v">{{ v }}</option></select></label>
                                <label class="ctl-row"><span class="ctl-label">Decoration</span><select class="ctl-input" :value="sv('textDecoration')" @change="setS('textDecoration', $event.target.value)"><option value="">{{ ph('textDecoration') || "Default" }}</option><option v-for="v in ['none', 'underline', 'line-through', 'overline']" :key="v" :value="v">{{ v }}</option></select></label>
                            </div>
                            <div class="ctl-row"><span class="ctl-label">Alignment</span><div class="ctl-seg"><button v-for="[v, l] in [['left', 'Left'], ['center', 'Center'], ['right', 'Right'], ['justify', 'Justify']]" :key="v" type="button" :class="{ on: (sv('textAlign') || ph('textAlign')) === v }" @click="setS('textAlign', v)">{{ l }}</button></div></div>
                            <label class="ctl-row"><span class="ctl-label">Text color</span><ColorInput :model-value="sv('color')" :placeholder="ph('color')" @update:model-value="setS('color', $event)" /></label>
                            <label class="ctl-row"><span class="ctl-label">Text shadow</span><input class="ctl-input" :value="sv('textShadow')" :placeholder="ph('textShadow') || '0 2px 4px rgba(0,0,0,.3)'" @change="setS('textShadow', $event.target.value.trim())" /></label>
                        </template>

                        <!-- Background -->
                        <template v-else-if="key === 'background'">
                            <div class="ctl-seg"><button v-for="[v, l] in [['', 'None'], ['color', 'Color'], ['gradient', 'Gradient'], ['image', 'Image']]" :key="v" type="button" :class="{ on: bgType === v }" @click="setS('bgType', v)">{{ l }}</button></div>
                            <label v-if="bgType === 'color' || bgType === 'image'" class="ctl-row"><span class="ctl-label">Color</span><ColorInput :model-value="sv('bgColor')" :placeholder="ph('bgColor')" @update:model-value="setS('bgColor', $event)" /></label>
                            <template v-if="bgType === 'gradient' || (bgType === 'image' && (sv('bgLayerGradient') || ph('bgLayerGradient')))">
                                <div class="ctl-grid2">
                                    <label class="ctl-row"><span class="ctl-label">Type</span><select class="ctl-input" :value="sv('bgGradientType')" @change="setS('bgGradientType', $event.target.value)"><option value="">{{ ph('bgGradientType') || "Linear" }}</option><option value="linear">Linear</option><option value="radial">Radial</option></select></label>
                                    <label class="ctl-row"><span class="ctl-label">Angle (deg)</span><input class="ctl-input" type="number" :value="sv('bgGradientAngle')" :placeholder="ph('bgGradientAngle') || '180'" @change="setS('bgGradientAngle', $event.target.value)" /></label>
                                </div>
                                <label class="ctl-row"><span class="ctl-label">From color</span><ColorInput :model-value="sv('bgGradientFrom')" :placeholder="ph('bgGradientFrom')" @update:model-value="setS('bgGradientFrom', $event)" /></label>
                                <label class="ctl-row"><span class="ctl-label">To color</span><ColorInput :model-value="sv('bgGradientTo')" :placeholder="ph('bgGradientTo')" @update:model-value="setS('bgGradientTo', $event)" /></label>
                                <div class="ctl-grid2">
                                    <label class="ctl-row"><span class="ctl-label">From stop</span><Dimension :model-value="sv('bgGradientFromStop')" :placeholder="ph('bgGradientFromStop') || '0%'" :units="['%']" @update:model-value="setS('bgGradientFromStop', $event)" /></label>
                                    <label class="ctl-row"><span class="ctl-label">To stop</span><Dimension :model-value="sv('bgGradientToStop')" :placeholder="ph('bgGradientToStop') || '100%'" :units="['%']" @update:model-value="setS('bgGradientToStop', $event)" /></label>
                                </div>
                            </template>
                            <template v-if="bgType === 'image'">
                                <div class="ctl-media">
                                    <div v-if="sv('bgImage') || ph('bgImage')" class="ctl-thumb" :style="{ backgroundImage: `url(${sv('bgImage') || ph('bgImage')})` }"></div>
                                    <input class="ctl-input" :value="sv('bgImage')" :placeholder="ph('bgImage') || 'Image URL'" @change="setS('bgImage', $event.target.value.trim())" />
                                    <MediaPicker :model-value="sv('bgImage')" label="Choose background image" @update:model-value="setS('bgImage', $event)" />
                                </div>
                                <div class="ctl-grid2">
                                    <label class="ctl-row"><span class="ctl-label">Position</span><select class="ctl-input" :value="sv('bgPosition')" @change="setS('bgPosition', $event.target.value)"><option value="">{{ ph('bgPosition') || "Default" }}</option><option v-for="v in ['center center', 'top center', 'bottom center', 'center left', 'center right', 'top left', 'top right']" :key="v" :value="v">{{ v }}</option></select></label>
                                    <label class="ctl-row"><span class="ctl-label">Size</span><select class="ctl-input" :value="sv('bgSize')" @change="setS('bgSize', $event.target.value)"><option value="">{{ ph('bgSize') || "Default" }}</option><option v-for="v in ['cover', 'contain', 'auto', '100% auto']" :key="v" :value="v">{{ v }}</option></select></label>
                                    <label class="ctl-row"><span class="ctl-label">Repeat</span><select class="ctl-input" :value="sv('bgRepeat')" @change="setS('bgRepeat', $event.target.value)"><option value="">{{ ph('bgRepeat') || "Default" }}</option><option v-for="v in ['no-repeat', 'repeat', 'repeat-x', 'repeat-y']" :key="v" :value="v">{{ v }}</option></select></label>
                                    <label class="ctl-row"><span class="ctl-label">Attachment</span><select class="ctl-input" :value="sv('bgAttachment')" @change="setS('bgAttachment', $event.target.value)"><option value="">{{ ph('bgAttachment') || "Scroll" }}</option><option value="scroll">Scroll</option><option value="fixed">Fixed (parallax)</option></select></label>
                                </div>
                                <label class="ctl-toggle"><span>Gradient layer over the image</span><input type="checkbox" :checked="!!(sv('bgLayerGradient') || ph('bgLayerGradient'))" @change="setS('bgLayerGradient', $event.target.checked || '')" /><i></i></label>
                            </template>
                            <template v-if="box">
                                <p class="ctl-sub">Overlay & video (sections and containers)</p>
                                <label class="ctl-row"><span class="ctl-label">Overlay color</span><ColorInput :model-value="sv('bgOverlayColor')" :placeholder="ph('bgOverlayColor')" @update:model-value="setS('bgOverlayColor', $event)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Overlay opacity</span><div class="ctl-slider"><input type="range" min="0" max="1" step="0.05" :value="sv('bgOverlayOpacity') || ph('bgOverlayOpacity') || 0.5" @input="setS('bgOverlayOpacity', $event.target.value)" /><span>{{ sv('bgOverlayOpacity') || ph('bgOverlayOpacity') || 0.5 }}</span></div></label>
                                <label v-if="state.device === 'desktop' && state.styleState === 'normal'" class="ctl-row"><span class="ctl-label">Background video (mp4 URL)</span><input class="ctl-input" :value="sv('bgVideo')" placeholder="https://…/video.mp4" @change="setS('bgVideo', $event.target.value.trim())" /><MediaPicker :model-value="sv('bgVideo')" label="Choose video" @update:model-value="setS('bgVideo', $event)" /></label>
                            </template>
                        </template>

                        <!-- Border -->
                        <template v-else-if="key === 'border'">
                            <div class="ctl-grid2">
                                <label class="ctl-row"><span class="ctl-label">Border style</span><select class="ctl-input" :value="sv('borderStyle')" @change="setS('borderStyle', $event.target.value)"><option value="">{{ ph('borderStyle') || "None" }}</option><option v-for="v in ['none', 'solid', 'dashed', 'dotted', 'double']" :key="v" :value="v">{{ v }}</option></select></label>
                                <label class="ctl-row"><span class="ctl-label">Width (all sides)</span><Dimension :model-value="sv('borderWidth')" :placeholder="ph('borderWidth')" :units="['px', 'em']" @update:model-value="setS('borderWidth', $event)" /></label>
                            </div>
                            <SpacingBox :key="'b' + node.id + bucket" :values="styleOf" :placeholders="placeholders(['borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth'])" :keys="['borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth']" @set="setS" />
                            <label class="ctl-row"><span class="ctl-label">Border color</span><ColorInput :model-value="sv('borderColor')" :placeholder="ph('borderColor')" @update:model-value="setS('borderColor', $event)" /></label>
                            <span class="ctl-label">Corner radius</span>
                            <SpacingBox :key="'r' + node.id + bucket" :values="styleOf" :placeholders="placeholders(['radiusTopLeft', 'radiusTopRight', 'radiusBottomRight', 'radiusBottomLeft'])" :keys="['radiusTopLeft', 'radiusTopRight', 'radiusBottomRight', 'radiusBottomLeft']" :labels="['Top L', 'Top R', 'Bottom R', 'Bottom L']" @set="setS" />
                            <div class="ctl-quick"><button v-for="r in ['0', '6px', '12px', '20px', '999px']" :key="r" type="button" @click="['radiusTopLeft', 'radiusTopRight', 'radiusBottomRight', 'radiusBottomLeft'].forEach((k) => setS(k, r))">{{ r === '999px' ? 'Pill' : r }}</button></div>
                            <p class="ctl-sub">Outline</p>
                            <div class="ctl-grid2">
                                <label class="ctl-row"><span class="ctl-label">Style</span><select class="ctl-input" :value="sv('outlineStyle')" @change="setS('outlineStyle', $event.target.value)"><option value="">{{ ph('outlineStyle') || "None" }}</option><option v-for="v in ['none', 'solid', 'dashed', 'dotted']" :key="v" :value="v">{{ v }}</option></select></label>
                                <label class="ctl-row"><span class="ctl-label">Width</span><Dimension :model-value="sv('outlineWidth')" :placeholder="ph('outlineWidth')" :units="['px']" @update:model-value="setS('outlineWidth', $event)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Offset</span><Dimension :model-value="sv('outlineOffset')" :placeholder="ph('outlineOffset')" :units="['px']" @update:model-value="setS('outlineOffset', $event)" /></label>
                            </div>
                            <label class="ctl-row"><span class="ctl-label">Outline color</span><ColorInput :model-value="sv('outlineColor')" :placeholder="ph('outlineColor')" @update:model-value="setS('outlineColor', $event)" /></label>
                        </template>

                        <!-- Shadow -->
                        <template v-else-if="key === 'shadow'">
                            <div class="ctl-grid2">
                                <label v-for="[k, l] in [['shadowX', 'Horizontal'], ['shadowY', 'Vertical'], ['shadowBlur', 'Blur'], ['shadowSpread', 'Spread']]" :key="k" class="ctl-row"><span class="ctl-label">{{ l }}</span><Dimension :model-value="sv(k)" :placeholder="ph(k)" :units="['px']" @update:model-value="setS(k, $event)" /></label>
                            </div>
                            <label class="ctl-row"><span class="ctl-label">Shadow color</span><ColorInput :model-value="sv('shadowColor')" :placeholder="ph('shadowColor')" @update:model-value="setS('shadowColor', $event)" /></label>
                            <label class="ctl-toggle"><span>Inset (inner shadow)</span><input type="checkbox" :checked="!!(sv('shadowInset') || ph('shadowInset'))" @change="setS('shadowInset', $event.target.checked || '')" /><i></i></label>
                            <div class="ctl-quick">
                                <button type="button" @click="setS('shadowX', '0'); setS('shadowY', '2px'); setS('shadowBlur', '8px'); setS('shadowSpread', '0'); setS('shadowColor', 'rgba(15,23,42,.08)')">Soft</button>
                                <button type="button" @click="setS('shadowX', '0'); setS('shadowY', '12px'); setS('shadowBlur', '32px'); setS('shadowSpread', '0'); setS('shadowColor', 'rgba(15,23,42,.14)')">Medium</button>
                                <button type="button" @click="setS('shadowX', '0'); setS('shadowY', '24px'); setS('shadowBlur', '60px'); setS('shadowSpread', '-10px'); setS('shadowColor', 'rgba(15,23,42,.25)')">Strong</button>
                                <button type="button" @click="setS('shadowColor', 'none')">None</button>
                            </div>
                        </template>

                        <!-- Effects -->
                        <template v-else-if="key === 'effects'">
                            <label class="ctl-row"><span class="ctl-label">Opacity</span><div class="ctl-slider"><input type="range" min="0" max="1" step="0.05" :value="sv('opacity') || ph('opacity') || 1" @input="setS('opacity', $event.target.value)" /><span>{{ sv('opacity') || ph('opacity') || 1 }}</span></div></label>
                            <div class="ctl-grid2">
                                <label class="ctl-row"><span class="ctl-label">Move X</span><Dimension :model-value="sv('translateX')" :placeholder="ph('translateX')" :units="['px', '%']" @update:model-value="setS('translateX', $event)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Move Y</span><Dimension :model-value="sv('translateY')" :placeholder="ph('translateY')" :units="['px', '%']" @update:model-value="setS('translateY', $event)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Rotate (deg)</span><input class="ctl-input" type="number" :value="sv('rotate')" :placeholder="ph('rotate') || '0'" @change="setS('rotate', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Scale</span><input class="ctl-input" type="number" step="0.05" :value="sv('scale')" :placeholder="ph('scale') || '1'" @change="setS('scale', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Skew (deg)</span><input class="ctl-input" type="number" :value="sv('skewX')" :placeholder="ph('skewX') || '0'" @change="setS('skewX', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Transition (ms)</span><input class="ctl-input" type="number" min="0" :value="sv('transitionDuration')" :placeholder="ph('transitionDuration') || '0'" @change="setS('transitionDuration', $event.target.value)" /></label>
                            </div>
                            <p class="ctl-sub">CSS filters</p>
                            <div class="ctl-grid2">
                                <label class="ctl-row"><span class="ctl-label">Blur (px)</span><input class="ctl-input" type="number" min="0" :value="sv('blur')" :placeholder="ph('blur') || '0'" @change="setS('blur', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Brightness %</span><input class="ctl-input" type="number" min="0" :value="sv('brightness')" :placeholder="ph('brightness') || '100'" @change="setS('brightness', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Contrast %</span><input class="ctl-input" type="number" min="0" :value="sv('contrast')" :placeholder="ph('contrast') || '100'" @change="setS('contrast', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Saturation %</span><input class="ctl-input" type="number" min="0" :value="sv('saturate')" :placeholder="ph('saturate') || '100'" @change="setS('saturate', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Grayscale %</span><input class="ctl-input" type="number" min="0" max="100" :value="sv('grayscale')" :placeholder="ph('grayscale') || '0'" @change="setS('grayscale', $event.target.value)" /></label>
                                <label class="ctl-row"><span class="ctl-label">Cursor</span><select class="ctl-input" :value="sv('cursor')" @change="setS('cursor', $event.target.value)"><option value="">{{ ph('cursor') || "Default" }}</option><option v-for="v in ['pointer', 'default', 'zoom-in', 'not-allowed']" :key="v" :value="v">{{ v }}</option></select></label>
                            </div>
                            <p class="ctl-sub">Icons & accents inside this element</p>
                            <div class="ctl-grid2">
                                <label class="ctl-row"><span class="ctl-label">Icon size</span><Dimension :model-value="sv('iconSize')" :placeholder="ph('iconSize')" :units="['px', 'em']" @update:model-value="setS('iconSize', $event)" /></label>
                            </div>
                            <label class="ctl-row"><span class="ctl-label">Icon color</span><ColorInput :model-value="sv('iconColor')" :placeholder="ph('iconColor')" @update:model-value="setS('iconColor', $event)" /></label>
                            <label class="ctl-row"><span class="ctl-label">Accent color</span><ColorInput :model-value="sv('accentColor')" :placeholder="ph('accentColor')" @update:model-value="setS('accentColor', $event)" /></label>
                        </template>
                    </div>
                </section>
            </template>

            <!-- ADVANCED -->
            <template v-else>
                <label class="ctl-row"><span class="ctl-label">Name in navigator</span><input class="ctl-input" :value="node.name || ''" :placeholder="def.label" @change="rename($event.target.value)" /></label>
                <div class="ctl-grid2">
                    <label class="ctl-row"><span class="ctl-label">CSS ID (anchor)</span><input class="ctl-input" :value="adv.cssId || ''" placeholder="order" @change="setA('cssId', $event.target.value.trim().replace(/[^A-Za-z0-9_-]/g, ''))" /></label>
                    <label class="ctl-row"><span class="ctl-label">CSS classes</span><input class="ctl-input" :value="adv.cssClass || ''" placeholder="my-class" @change="setA('cssClass', $event.target.value.trim())" /></label>
                </div>
                <small class="ctl-help" v-if="adv.cssId">Link to it with <code>#{{ adv.cssId }}</code> (buttons, menus).</small>
                <label class="ctl-row"><span class="ctl-label">Make the whole element a link</span><input class="ctl-input" :value="adv.link || ''" placeholder="https:// or #order" @change="setA('link', $event.target.value.trim())" /></label>
                <label class="ctl-row"><span class="ctl-label">Sticky</span><select class="ctl-input" :value="adv.sticky || ''" @change="setA('sticky', $event.target.value)"><option value="">Not sticky</option><option value="top">Stick to top while scrolling</option><option value="bottom">Stick to bottom</option></select></label>

                <p class="ctl-sub">Entrance animation</p>
                <label class="ctl-row"><span class="ctl-label">Animation</span><select class="ctl-input" :value="adv.animation || ''" @change="setA('animation', $event.target.value)"><option v-for="[v, l] in animations" :key="v" :value="v">{{ l }}</option></select></label>
                <div v-if="adv.animation" class="ctl-grid2">
                    <label class="ctl-row"><span class="ctl-label">Duration (ms)</span><input class="ctl-input" type="number" min="100" max="5000" :value="adv.animationDuration || 900" @change="setA('animationDuration', Number($event.target.value))" /></label>
                    <label class="ctl-row"><span class="ctl-label">Delay (ms)</span><input class="ctl-input" type="number" min="0" max="5000" :value="adv.animationDelay || 0" @change="setA('animationDelay', Number($event.target.value))" /></label>
                </div>

                <p class="ctl-sub">Responsive visibility</p>
                <div class="in-visibility">
                    <label v-for="device in DEVICES" :key="device" :class="{ off: (adv.hideOn || []).includes(device) }"><input type="checkbox" :checked="!(adv.hideOn || []).includes(device)" @change="toggleHide(device)" /><component :is="deviceIcons[device]" :size="14" :style="device === 'mobileLandscape' ? 'transform:rotate(90deg)' : ''" />{{ DEVICE_LABELS[device] }}</label>
                </div>
                <small class="ctl-help">Unchecked devices hide this element on the live page (shown faded in the editor).</small>

                <p class="ctl-sub">Custom CSS</p>
                <textarea class="ctl-input ctl-code" rows="7" spellcheck="false" :value="adv.customCss || ''" placeholder="selector { border: 2px solid red; }&#10;selector:hover img { transform: scale(1.05); }" @change="setA('customCss', $event.target.value)"></textarea>
                <small class="ctl-help">Use <code>selector</code> for this element. Plain declarations (e.g. <code>color: red;</code>) apply to it directly. Scripts and imports are removed.</small>
            </template>
        </div>
    </div>
</template>
