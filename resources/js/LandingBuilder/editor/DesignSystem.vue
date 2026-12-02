<script setup>
// Global design system: colours, fonts, type scale, buttons, spacing, radius, shadows, container.
import { ref } from "vue";
import { Plus, Trash2, X } from "@lucide/vue";
import Swal from "sweetalert2";
import { clone } from "../core/schema";
import { useEditor } from "./useEditor";

const emit = defineEmits(["close"]);
const editor = useEditor();
const { state } = editor;
const original = clone(state.design);
const tab = ref("colors");
const saving = ref(false);
const fonts = ["Hind Siliguri", "Noto Sans Bengali", "Baloo Da 2", "Anek Bangla", "Tiro Bangla", "Inter", "Poppins", "Roboto", "Open Sans", "Montserrat", "Lato", "Playfair Display", "Oswald", "Raleway", "Figtree", "DM Sans", "Cormorant Garamond"];
function addColor() {
    const key = "custom-" + Math.random().toString(36).slice(2, 6);
    state.design.colors.push({ key, name: "New color", value: "#6366f1" });
}
async function removeColor(index) {
    const color = state.design.colors[index];
    const answer = await Swal.fire({ title: `Remove “${color.name}”?`, text: "Elements using it fall back to their default color.", icon: "warning", showCancelButton: true, confirmButtonText: "Remove", confirmButtonColor: "#b42318" });
    if (answer.isConfirmed) state.design.colors.splice(index, 1);
}
async function save() {
    saving.value = true;
    if (await editor.saveDesign()) emit("close");
    saving.value = false;
}
function cancel() {
    state.design = original;
    emit("close");
}
</script>

<template>
    <div class="md-backdrop" @click.self="cancel">
        <section class="md" role="dialog" aria-modal="true" aria-label="Global design system">
            <header class="md-head"><div><h2>Global design system</h2><small class="ctl-help">Shared by every landing page. Elements using global values update automatically.</small></div><button type="button" class="md-x" aria-label="Close" @click="cancel"><X :size="18" /></button></header>
            <div class="md-layout">
                <nav class="md-nav">
                    <button v-for="[key, label] in [['colors', 'Colors'], ['type', 'Typography'], ['buttons', 'Buttons'], ['spacing', 'Spacing & shape']]" :key="key" type="button" :class="{ active: tab === key }" @click="tab = key">{{ label }}</button>
                </nav>
                <div class="md-body">
                    <template v-if="tab === 'colors'">
                        <div v-for="(color, index) in state.design.colors" :key="color.key" class="md-color">
                            <label class="ctl-swatch" :style="{ background: color.value }"><input v-model="color.value" type="color" /></label>
                            <input v-model="color.name" class="ctl-input" />
                            <input v-model="color.value" class="ctl-input md-hex" />
                            <code>--lp-color-{{ color.key }}</code>
                            <button type="button" class="ctl-mini" title="Remove" @click="removeColor(index)"><Trash2 :size="14" /></button>
                        </div>
                        <button type="button" class="ctl-btn" @click="addColor"><Plus :size="14" /> Add color</button>
                    </template>
                    <template v-else-if="tab === 'type'">
                        <div class="ctl-grid2">
                            <label class="ctl-row"><span class="ctl-label">Heading font</span><input v-model="state.design.fonts.heading" class="ctl-input" list="lp-font-list" /></label>
                            <label class="ctl-row"><span class="ctl-label">Body font</span><input v-model="state.design.fonts.body" class="ctl-input" list="lp-font-list" /></label>
                        </div>
                        <datalist id="lp-font-list"><option v-for="font in fonts" :key="font" :value="font" /></datalist>
                        <div class="ctl-grid3">
                            <label class="ctl-row"><span class="ctl-label">Body size</span><input v-model="state.design.typography.baseSize" class="ctl-input" /></label>
                            <label class="ctl-row"><span class="ctl-label">Line height</span><input v-model="state.design.typography.lineHeight" class="ctl-input" /></label>
                            <label class="ctl-row"><span class="ctl-label">Heading weight</span><input v-model="state.design.typography.headingWeight" class="ctl-input" /></label>
                            <label v-for="h in ['h1', 'h2', 'h3', 'h4', 'h5', 'h6']" :key="h" class="ctl-row"><span class="ctl-label">{{ h.toUpperCase() }} size</span><input v-model="state.design.typography[h]" class="ctl-input" /></label>
                        </div>
                        <div class="md-type-preview" :style="{ fontFamily: state.design.fonts.body }">
                            <strong :style="{ fontFamily: state.design.fonts.heading, fontSize: state.design.typography.h2, fontWeight: state.design.typography.headingWeight }">Heading preview — শিরোনাম</strong>
                            <p :style="{ fontSize: state.design.typography.baseSize, lineHeight: state.design.typography.lineHeight }">Body text preview. বাংলা লেখা এমন দেখাবে।</p>
                        </div>
                    </template>
                    <template v-else-if="tab === 'buttons'">
                        <div class="ctl-grid2">
                            <label class="ctl-row"><span class="ctl-label">Background</span><input v-model="state.design.button.bg" class="ctl-input" type="color" /></label>
                            <label class="ctl-row"><span class="ctl-label">Hover background</span><input v-model="state.design.button.hoverBg" class="ctl-input" type="color" /></label>
                            <label class="ctl-row"><span class="ctl-label">Text color</span><input v-model="state.design.button.color" class="ctl-input" type="color" /></label>
                            <label class="ctl-row"><span class="ctl-label">Corner radius</span><input v-model="state.design.button.radius" class="ctl-input" /></label>
                            <label class="ctl-row"><span class="ctl-label">Padding Y</span><input v-model="state.design.button.paddingY" class="ctl-input" /></label>
                            <label class="ctl-row"><span class="ctl-label">Padding X</span><input v-model="state.design.button.paddingX" class="ctl-input" /></label>
                            <label class="ctl-row"><span class="ctl-label">Font size</span><input v-model="state.design.button.fontSize" class="ctl-input" /></label>
                            <label class="ctl-row"><span class="ctl-label">Font weight</span><input v-model="state.design.button.fontWeight" class="ctl-input" /></label>
                        </div>
                        <button type="button" class="md-btn-preview" :style="{ background: state.design.button.bg, color: state.design.button.color, borderRadius: state.design.button.radius, padding: `${state.design.button.paddingY} ${state.design.button.paddingX}`, fontSize: state.design.button.fontSize, fontWeight: state.design.button.fontWeight }">Order now</button>
                    </template>
                    <template v-else>
                        <div class="ctl-grid2">
                            <label class="ctl-row"><span class="ctl-label">Container width</span><input v-model="state.design.container.width" class="ctl-input" /></label>
                            <label class="ctl-row"><span class="ctl-label">Container side padding</span><input v-model="state.design.container.padding" class="ctl-input" /></label>
                            <label class="ctl-row"><span class="ctl-label">Section spacing</span><input v-model="state.design.spacing.section" class="ctl-input" /></label>
                            <label class="ctl-row"><span class="ctl-label">Default gap</span><input v-model="state.design.spacing.gap" class="ctl-input" /></label>
                            <label v-for="r in ['sm', 'md', 'lg']" :key="r" class="ctl-row"><span class="ctl-label">Radius {{ r }}</span><input v-model="state.design.radius[r]" class="ctl-input" /></label>
                        </div>
                        <label v-for="sh in ['sm', 'md', 'lg']" :key="sh" class="ctl-row"><span class="ctl-label">Shadow {{ sh }} — var(--lp-shadow-{{ sh }})</span><input v-model="state.design.shadows[sh]" class="ctl-input" /></label>
                        <small class="ctl-help">Page content width in Page settings overrides the container width for that page.</small>
                    </template>
                </div>
            </div>
            <footer class="md-foot"><button type="button" class="ctl-btn" @click="cancel">Cancel</button><button type="button" class="ctl-btn primary" :disabled="saving" @click="save">{{ saving ? "Saving…" : "Save global design" }}</button></footer>
        </section>
    </div>
</template>
