<script setup>
// Layer panel: the page tree. Click to select, drag to reorder / move between containers,
// toggle visibility and locking.
import { computed, ref } from "vue";
import { ChevronRight, Eye, EyeOff, Lock, Unlock } from "@lucide/vue";
import { createFromLibrary, definitionOf } from "../core/widgets";
import { contains, findNode, isContainer, locate } from "../core/schema";
import { editorIcon } from "./editorIcons";
import { useEditor } from "./useEditor";

const editor = useEditor();
const { state } = editor;
const closed = ref({});
const hint = ref(null);

const rows = computed(() => {
    const list = [];
    const visit = (nodes, depth) => nodes.forEach((node) => {
        list.push({ node, depth });
        if (isContainer(node) && !closed.value[node.id]) visit(node.children, depth + 1);
    });
    visit(state.doc.root, 0);
    return list;
});
const label = (node) => node.name || (node.type === "global" ? state.componentList.find((c) => c.id === node.props?.componentId)?.name || "Global" : definitionOf(node.type).label);

function dragStart(event, node) {
    if (editor.isLocked(node.id)) return event.preventDefault();
    state.drag = { kind: "move", id: node.id };
    event.dataTransfer.effectAllowed = "move";
    event.dataTransfer.setData("text/plain", "lp-move");
}
function where(event, row) {
    const rect = event.currentTarget.getBoundingClientRect();
    const y = (event.clientY - rect.top) / rect.height;
    if (isContainer(row.node) && y > 0.28 && y < 0.72) return "inside";
    return y < 0.5 ? "before" : "after";
}
function over(event, row) {
    if (!state.drag) return;
    const dragged = state.drag.kind === "move" ? findNode(state.doc.root, state.drag.id) : null;
    if (dragged && contains(dragged, row.node.id)) return (hint.value = null);
    event.preventDefault();
    hint.value = { id: row.node.id, pos: where(event, row) };
}
function drop(event, row) {
    event.preventDefault();
    const drag = state.drag;
    const target = hint.value;
    state.drag = null;
    hint.value = null;
    if (!drag || !target) return;
    let parentId;
    let index;
    if (target.pos === "inside") {
        parentId = row.node.id;
        index = row.node.children.length;
    } else {
        const hit = locate(state.doc.root, row.node.id);
        parentId = hit.parent?.id ?? null;
        index = hit.index + (target.pos === "after" ? 1 : 0);
    }
    if (drag.kind === "move") editor.move(drag.id, parentId, index);
    else editor.insert(createFromLibrary(drag.entry), parentId, index);
}
function menu(event, node) {
    editor.select(node.id);
    state.menu = { x: event.clientX, y: event.clientY };
}
async function rename(node) {
    const name = window.prompt("Name in the navigator", label(node));
    if (name !== null) editor.update(node.id, (n) => { if (name.trim()) n.name = name.trim(); else delete n.name; }, "Rename", false);
}
</script>

<template>
    <div class="nv" @dragleave.self="hint = null">
        <p v-if="!rows.length" class="nv-empty">The page is empty. Add elements from the Elements tab.</p>
        <div v-for="row in rows" :key="row.node.id" draggable="true"
            :class="['nv-row', state.selected.includes(row.node.id) && 'is-selected', row.node.hidden && 'is-hidden', hint?.id === row.node.id && 'drop-' + hint.pos]"
            :style="{ paddingLeft: 8 + row.depth * 14 + 'px' }"
            @click="editor.select(row.node.id, $event.ctrlKey || $event.metaKey || $event.shiftKey)" @dblclick="rename(row.node)"
            @mouseenter="state.hovered = row.node.id" @mouseleave="state.hovered = null" @contextmenu.prevent="menu($event, row.node)"
            @dragstart="dragStart($event, row.node)" @dragover="over($event, row)" @drop="drop($event, row)" @dragend="state.drag = null; hint = null">
            <button v-if="row.node.children" type="button" class="nv-twist" :class="{ open: !closed[row.node.id] }" @click.stop="closed[row.node.id] = !closed[row.node.id]"><ChevronRight :size="13" /></button>
            <span v-else class="nv-twist"></span>
            <component :is="editorIcon(definitionOf(row.node.type).icon)" :size="14" class="nv-icon" />
            <span class="nv-label">{{ label(row.node) }}</span>
            <span class="nv-tools">
                <button type="button" :title="row.node.locked ? 'Unlock' : 'Lock'" :class="{ on: row.node.locked }" @click.stop="editor.toggleFlag(row.node.id, 'locked')"><Lock v-if="row.node.locked" :size="13" /><Unlock v-else :size="13" /></button>
                <button type="button" :title="row.node.hidden ? 'Show' : 'Hide'" :class="{ on: row.node.hidden }" @click.stop="editor.toggleFlag(row.node.id, 'hidden')"><EyeOff v-if="row.node.hidden" :size="13" /><Eye v-else :size="13" /></button>
            </span>
        </div>
        <p class="nv-help">Drag rows to reorder. Double-click to rename. Right-click for more.</p>
    </div>
</template>

<style scoped>
.nv { min-height: 0; flex: 1; overflow-y: auto; padding: 8px 6px 16px; }
.nv-row { position: relative; display: flex; align-items: center; gap: 4px; height: 30px; border-radius: 7px; padding-right: 6px; color: #334155; font-size: 12.5px; cursor: pointer; user-select: none; }
.nv-row:hover { background: #f1f5f9; }
.nv-row.is-selected { background: #dbeafe; color: #1d4ed8; }
.nv-row.is-hidden .nv-label { opacity: .45; text-decoration: line-through; }
.nv-row.drop-before { box-shadow: inset 0 2px 0 #2563eb; }
.nv-row.drop-after { box-shadow: inset 0 -2px 0 #2563eb; }
.nv-row.drop-inside { background: #eff6ff; outline: 2px dashed #2563eb; outline-offset: -2px; }
.nv-twist { display: grid; width: 18px; height: 18px; flex: 0 0 18px; place-items: center; border: 0; border-radius: 4px; background: none; color: #94a3b8; padding: 0; cursor: pointer; }
.nv-twist svg { transition: transform .15s; }
.nv-twist.open svg { transform: rotate(90deg); }
.nv-icon { flex: 0 0 auto; color: #64748b; }
.nv-label { min-width: 0; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 500; }
.nv-tools { display: none; gap: 2px; }
.nv-row:hover .nv-tools, .nv-tools:has(.on) { display: flex; }
.nv-tools button { display: grid; width: 22px; height: 22px; place-items: center; border: 0; border-radius: 5px; background: none; color: #64748b; cursor: pointer; padding: 0; }
.nv-tools button:hover, .nv-tools button.on { background: #e2e8f0; color: #0f172a; }
.nv-empty, .nv-help { padding: 14px 10px; color: #94a3b8; font-size: 12px; text-align: center; }
</style>
