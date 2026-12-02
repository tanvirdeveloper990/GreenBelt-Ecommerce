<script setup>
// AI assistant: the admin types an instruction, Claude proposes a small list of edits,
// the admin reviews them, then applies (undoable). Only the targeted parts change.
import { computed, ref } from "vue";
import { Bot, Check, Loader2, Send, Undo2, X } from "@lucide/vue";
import { api } from "../core/api";
import { walk } from "../core/schema";
import { definitionOf } from "../core/widgets";
import { toast, useEditor } from "./useEditor";

const emit = defineEmits(["close"]);
const editor = useEditor();
const { state } = editor;
const instruction = ref("");
const busy = ref(false);
const error = ref("");
const result = ref(null);
const chosen = ref([]);
const applied = ref(false);
const examples = ["হেডলাইনটি আরও প্রফেশনাল করে লিখুন", "Make the hero section a dark premium design", "Make the product section more attractive", "Add a warranty information section", "Make the mobile design cleaner", "Change the main colour to deep navy"];

const plain = (html) => String(html || "").replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim();
function outline() {
    const list = [];
    const selected = new Set();
    if (state.selected[0]) walk([editor.selectedNode.value].filter(Boolean), (n) => { selected.add(n.id); });
    walk(state.doc.root, (node, parent, index, depth) => {
        if (list.length >= 480) return false;
        const p = node.props || {};
        const text = p.text || p.title || plain(p.html) || p.ctaText || p.buttonText || "";
        const desktop = node.style?.desktop || {};
        const keep = selected.has(node.id) || depth === 0 ? desktop : {};
        list.push({
            id: node.id, type: node.type, depth, name: node.name || p.role || definitionOf(node.type).label,
            text: String(text).slice(0, 280), locked: editor.isLocked(node.id),
            style: Object.fromEntries(Object.entries(keep).filter(([, v]) => typeof v === "string").slice(0, 30)),
        });
    });
    return list;
}
async function ask() {
    if (!instruction.value.trim()) return;
    busy.value = true;
    error.value = "";
    result.value = null;
    applied.value = false;
    try {
        result.value = await api("POST", "/admin/landing-generator/assist", {
            instruction: instruction.value, outline: outline(), selected: state.selected[0] || null,
            theme: { colors: state.settings.theme?.colors || {}, fonts: state.settings.theme?.fonts || {} },
        });
        chosen.value = result.value.operations.map(() => true);
    } catch (e) {
        error.value = e.message;
    } finally {
        busy.value = false;
    }
}
const describe = (op) => {
    const node = op.target_id ? editor.findById(op.target_id) : null;
    const label = node ? node.name || definitionOf(node.type).label : "page";
    return {
        set_text: `Change text of “${label}” to: ${plain(op.value).slice(0, 120)}`,
        set_prop: `Set ${op.key} of “${label}” to ${op.value}`,
        set_style: `Style “${label}” (${op.device}): ${op.key} = ${op.value}`,
        set_theme: `Page theme: ${op.key.replace("_", " ")} = ${op.value}`,
        remove: `Remove “${label}”`,
        insert_section: `Add section “${op.preset}”${op.value ? `: ${op.value}` : ""}${node ? ` after “${label}”` : ""}`,
    }[op.op];
};
const selectedOps = computed(() => (result.value?.operations || []).filter((_, i) => chosen.value[i]));
function apply() {
    const count = editor.applyAiOps(selectedOps.value);
    applied.value = true;
    toast(`${count} change(s) applied. Use Undo if you don't like them.`);
}
function undo() {
    editor.undo();
    applied.value = false;
}
</script>

<template>
    <div class="md-backdrop ai-backdrop" @click.self="emit('close')">
        <section class="md md-narrow ai" role="dialog" aria-label="AI assistant">
            <header class="md-head"><div><h2><Bot :size="18" style="vertical-align:-3px" /> AI assistant</h2><small class="ctl-help">Describe a change. You review the list before anything is applied.{{ state.selected[0] ? " Works on the selected element first." : "" }}</small></div><button type="button" class="md-x" aria-label="Close" @click="emit('close')"><X :size="18" /></button></header>
            <div class="md-body">
                <textarea v-model="instruction" class="ctl-input" rows="3" maxlength="1000" placeholder="e.g. Make my sofa landing page look more luxurious" @keydown.ctrl.enter="ask"></textarea>
                <div class="ai-examples"><button v-for="ex in examples" :key="ex" type="button" @click="instruction = ex">{{ ex }}</button></div>
                <button type="button" class="ctl-btn primary" :disabled="busy || !instruction.trim()" @click="ask"><Loader2 v-if="busy" :size="14" class="spin" /><Send v-else :size="14" /> {{ busy ? "Thinking…" : "Suggest changes" }}</button>
                <p v-if="error" class="md-warn">{{ error }}</p>
                <template v-if="result">
                    <p class="ctl-note">{{ result.summary || "Suggested changes:" }}</p>
                    <p v-if="!result.operations.length" class="ctl-help">No safe changes were suggested. Try a more specific instruction.</p>
                    <label v-for="(op, index) in result.operations" :key="index" class="ai-op"><input v-model="chosen[index]" type="checkbox" :disabled="applied" /><span>{{ describe(op) }}</span></label>
                    <div v-if="result.operations.length" class="md-inline">
                        <button v-if="!applied" type="button" class="ctl-btn primary" :disabled="!selectedOps.length" @click="apply"><Check :size="14" /> Apply {{ selectedOps.length }} change(s)</button>
                        <template v-else><button type="button" class="ctl-btn" @click="undo"><Undo2 :size="14" /> Undo</button><button type="button" class="ctl-btn primary" @click="emit('close')">Keep</button></template>
                    </div>
                </template>
            </div>
        </section>
    </div>
</template>

<style scoped>
.ai-backdrop { place-items: start end; padding: 70px 20px 20px; background: rgba(15, 23, 42, .2); }
.ai-examples { display: flex; flex-wrap: wrap; gap: 4px; }
.ai-examples button { border: 1px solid #e2e8f0; border-radius: 99px; background: #fff; padding: 3px 9px; color: #475569; font-size: 11.5px; cursor: pointer; }
.ai-op { display: flex; gap: 8px; align-items: flex-start; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 10px; font-size: 12.5px; cursor: pointer; }
.ai-op input { margin-top: 2px; }
.spin { animation: aispin 1s linear infinite; }
@keyframes aispin { to { transform: rotate(360deg); } }
</style>
