<script setup>
// Live canvas. The page renders inside a same-origin iframe (through a Vue Teleport), so the
// admin stylesheet cannot leak in and media queries follow the chosen device width.
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from "vue";
import { ArrowUp, Copy, GripVertical, Lock, Plus, Trash2, LayoutTemplate, Bold, Italic, Underline, Link2, List, ListOrdered, Heading2, Heading3, RemoveFormatting } from "@lucide/vue";
import landingCss from "../landing.css?inline";
import PageRenderer from "../render/PageRenderer.vue";
import { provideLanding } from "../render/context";
import { contains, findNode, isContainer, locate } from "../core/schema";
import { createFromLibrary, definitionOf } from "../core/widgets";
import { DEVICE_WIDTHS, useEditor } from "./useEditor";

const emit = defineEmits(["key"]);
const editor = useEditor();
const { state } = editor;
const lp = provideLanding({ mode: "edit", page: state.page, store: editor.store });
lp.onInlineEdit = editor.onInlineEdit;
watch(() => state.catalog, (value) => { lp.catalog = value; }, { immediate: true });
watch(() => state.components, (value) => { lp.components = value; }, { immediate: true, deep: true });
watch(() => state.settings, (value) => { lp.settings = value; }, { immediate: true, deep: true });
watch(() => state.page, (value) => { lp.page = value; }, { immediate: true, deep: true });

const stage = ref(null);
const frame = ref(null);
const mount = ref(null);
const stageSize = reactive({ width: 1200, height: 800 });
const tick = ref(0);
const hint = ref(null);
let frameDoc = null;

const frameWidth = computed(() => {
    const device = DEVICE_WIDTHS[state.device];
    if (device) return device;
    const laptop = Number(state.settings?.breakpoints?.laptop) || 1366;
    return Math.max(stageSize.width - 2, laptop + 74);
});
const zoom = computed(() => Math.min(1, (stageSize.width - (state.device === "desktop" ? 2 : 48)) / frameWidth.value));
const frameHeight = computed(() => stageSize.height / zoom.value);

const editorCss = `
html,body{margin:0;min-height:100%;background:#fff}
body{overflow-x:hidden}
[data-lp-id]{cursor:default}
[contenteditable="true"]{outline:none;cursor:text;min-width:1em;display:inline-block}
.lp-editor-hidden{opacity:.35!important;outline:1px dashed #94a3b8!important}
.lpe-layer{position:fixed;inset:0;pointer-events:none;z-index:2147483000;font:12px system-ui,-apple-system,Segoe UI,sans-serif}
.lpe-hover{position:fixed;border:1px dashed #60a5fa;pointer-events:none}
.lpe-sel{position:fixed;border:2px solid #2563eb;pointer-events:none;box-shadow:0 0 0 1px rgba(255,255,255,.6)}
.lpe-sel.is-section{border-color:#16a34a}
.lpe-sel.is-locked{border-color:#f59e0b}
.lpe-bar{position:absolute;left:-2px;display:flex;align-items:center;gap:1px;pointer-events:auto;background:#2563eb;color:#fff;border-radius:6px 6px 0 0;padding:0 2px;height:24px;white-space:nowrap;box-shadow:0 2px 6px rgba(0,0,0,.15)}
.lpe-sel.is-section .lpe-bar{background:#16a34a}
.lpe-sel.is-locked .lpe-bar{background:#f59e0b}
.lpe-bar.is-below{border-radius:0 0 6px 6px}
.lpe-bar span{padding:0 6px;font-weight:600}
.lpe-bar button{display:grid;width:22px;height:22px;place-items:center;border:0;border-radius:4px;background:transparent;color:#fff;cursor:pointer;padding:0}
.lpe-bar button:hover{background:rgba(255,255,255,.22)}
.lpe-bar button[draggable="true"]{cursor:grab}
.lpe-tag{position:fixed;transform:translateY(-100%);background:#60a5fa;color:#fff;padding:1px 6px;border-radius:4px 4px 0 0;font-weight:600;pointer-events:none}
.lpe-line{position:fixed;background:#2563eb;border-radius:2px;box-shadow:0 0 0 2px rgba(37,99,235,.25);pointer-events:none}
.lpe-line::before,.lpe-line::after{content:"";position:absolute;width:8px;height:8px;border-radius:50%;background:#2563eb;top:50%;transform:translate(-50%,-50%)}
.lpe-line::before{left:0}.lpe-line::after{left:100%}
.lpe-line.is-v::before,.lpe-line.is-v::after{left:50%;top:0}.lpe-line.is-v::after{top:100%}
.lpe-into{position:fixed;background:rgba(37,99,235,.08);border:2px dashed #2563eb;border-radius:6px;pointer-events:none}
.lpe-rte{position:fixed;transform:translateY(calc(-100% - 6px));display:flex;gap:2px;padding:4px;border-radius:8px;background:#0f172a;pointer-events:auto;box-shadow:0 8px 20px rgba(0,0,0,.25)}
.lpe-rte button{display:grid;width:28px;height:28px;place-items:center;border:0;border-radius:6px;background:transparent;color:#e2e8f0;cursor:pointer}
.lpe-rte button:hover{background:#1e293b}
.lpe-add{display:flex;justify-content:center;gap:10px;padding:28px 16px 60px;font:14px system-ui,sans-serif}
.lpe-add button{display:inline-flex;align-items:center;gap:8px;border:2px dashed #cbd5e1;border-radius:12px;background:#f8fafc;color:#475569;padding:14px 22px;font-weight:600;cursor:pointer}
.lpe-add button:hover{border-color:#2563eb;color:#2563eb;background:#eff6ff}
.lpe-empty{display:grid;place-items:center;min-height:60vh;margin:24px;border:2px dashed #cbd5e1;border-radius:18px;color:#64748b;font:15px system-ui,sans-serif;text-align:center;padding:30px}
.lpe-empty strong{display:block;color:#0f172a;font-size:20px;margin-bottom:6px}
`;
const srcdoc = `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style id="lp-base"></style><style>${editorCss}</style><link id="lp-fonts" rel="stylesheet" href=""></head><body><div id="lp-canvas"></div></body></html>`;

const fontsHref = computed(() => {
    const fonts = [...new Set(["Hind Siliguri", state.design?.fonts?.heading, state.design?.fonts?.body, state.settings?.theme?.fonts?.heading, state.settings?.theme?.fonts?.body, ...(state.settings?.fonts || [])].filter((f) => f && /^[A-Za-z0-9 ]{2,60}$/.test(f)))];
    return fonts.length ? `https://fonts.googleapis.com/css2?${fonts.map((f) => "family=" + f.replace(/ /g, "+") + ":ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400").join("&")}&display=swap` : "";
});
watch(fontsHref, (href) => {
    const link = frameDoc?.getElementById("lp-fonts");
    if (link) link.href = href;
});

// ---- positions ----------------------------------------------------------------------
const elementOf = (id) => (frameDoc && id ? frameDoc.querySelector(`[data-lp-id="${CSS.escape(id)}"]`) : null);
const rectOf = (id) => {
    void tick.value;
    const element = elementOf(id);
    if (!element) return null;
    const r = element.getBoundingClientRect();
    return { top: r.top, left: r.left, width: r.width, height: r.height, bottom: r.bottom, right: r.right };
};
const boxStyle = (r) => (r ? { top: r.top + "px", left: r.left + "px", width: r.width + "px", height: r.height + "px" } : { display: "none" });
const selection = computed(() => state.selected.map((id) => {
    const node = findNode(state.doc.root, id);
    return node ? { id, node, rect: rectOf(id), locked: editor.isLocked(id), label: node.name || definitionOf(node.type).label } : null;
}).filter((item) => item && item.rect));
const hoverRect = computed(() => (state.hovered && !state.selected.includes(state.hovered) ? rectOf(state.hovered) : null));
const hoverLabel = computed(() => {
    const node = state.hovered && findNode(state.doc.root, state.hovered);
    return node ? node.name || definitionOf(node.type).label : "";
});
let raf = 0;
const refresh = () => {
    cancelAnimationFrame(raf);
    raf = requestAnimationFrame(() => { tick.value++; });
};
watch(() => [state.doc.root, state.selected, state.device, state.settings, state.design, state.catalog], () => nextTick(refresh), { deep: true });

// ---- inline text editing ------------------------------------------------------------
const inlineTypes = ["heading", "text", "button"];
watch(() => lp.editingId, (id) => {
    if (!id) return;
    nextTick(() => {
        const target = elementOf(id)?.querySelector("[contenteditable]");
        if (!target) return;
        target.focus();
        const range = frameDoc.createRange();
        range.selectNodeContents(target);
        const sel = frameDoc.getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
    });
});
watch(() => state.selected.join(","), () => {
    if (lp.editingId && !state.selected.includes(lp.editingId)) lp.editingId = null;
});
const editingRect = computed(() => {
    const node = lp.editingId && findNode(state.doc.root, lp.editingId);
    return node?.type === "text" ? rectOf(lp.editingId) : null;
});
function rte(command, value = null) {
    if (command === "createLink") {
        value = window.prompt("Link URL (https://, tel:, mailto: or #anchor)", "https://");
        if (!value) return;
    }
    frameDoc.execCommand(command, false, value);
}

// ---- drag & drop --------------------------------------------------------------------
function axisOf(element) {
    if (!element) return "y";
    const holder = element.querySelector(":scope > .lp-inner") || element;
    const style = frameDoc.defaultView.getComputedStyle(holder);
    if (style.display.includes("grid")) return "grid";
    return style.display.includes("flex") && style.flexDirection.startsWith("row") ? "x" : "y";
}
function lineFor(rect, axis, after) {
    if (axis === "x") return { left: (after ? rect.right : rect.left) - 2, top: rect.top, width: 4, height: rect.height, vertical: true };
    return { left: rect.left, top: (after ? rect.bottom : rect.top) - 2, width: rect.width, height: 4, vertical: false };
}
function computeDrop(event) {
    const drag = state.drag;
    if (!drag) return null;
    const dragged = drag.kind === "move" ? findNode(state.doc.root, drag.id) : null;
    let element = event.target instanceof Element ? event.target.closest("[data-lp-id]") : null;
    while (element && dragged && contains(dragged, element.dataset.lpId)) element = element.parentElement?.closest("[data-lp-id]") || null;

    if (!element) {
        // Root: between sections.
        const sections = state.doc.root.map((node) => ({ node, el: elementOf(node.id) })).filter((item) => item.el);
        let index = sections.length;
        let line = null;
        for (let i = 0; i < sections.length; i++) {
            const r = sections[i].el.getBoundingClientRect();
            if (event.clientY < r.top + r.height / 2) {
                index = i;
                line = lineFor(r, "y", false);
                break;
            }
        }
        if (!line && sections.length) line = lineFor(sections.at(-1).el.getBoundingClientRect(), "y", true);
        return { parentId: null, index: state.doc.root.indexOf(sections[index]?.node) >= 0 ? state.doc.root.indexOf(sections[index].node) : state.doc.root.length, line };
    }

    const id = element.dataset.lpId;
    const node = findNode(state.doc.root, id);
    const rect = element.getBoundingClientRect();
    const edge = Math.min(14, rect.height / 4);
    const nearEdge = event.clientY - rect.top < edge || rect.bottom - event.clientY < edge;
    if (isContainer(node) && !editor.isLocked(id) && !(nearEdge && node.children.length)) {
        const kids = node.children.map((child) => ({ child, el: elementOf(child.id) })).filter((item) => item.el && !(dragged && item.child.id === dragged.id));
        if (!kids.length) return { parentId: id, index: node.children.length, into: rect };
        const axis = axisOf(element);
        for (let i = 0; i < kids.length; i++) {
            const r = kids[i].el.getBoundingClientRect();
            const sameRow = event.clientY >= r.top && event.clientY <= r.bottom;
            const before = axis === "y" ? event.clientY < r.top + r.height / 2 : (sameRow ? event.clientX < r.left + r.width / 2 : event.clientY < r.top);
            if (before) return { parentId: id, index: node.children.indexOf(kids[i].child), line: lineFor(r, axis === "y" ? "y" : "x", false) };
        }
        const last = kids.at(-1);
        return { parentId: id, index: node.children.indexOf(last.child) + 1, line: lineFor(last.el.getBoundingClientRect(), axis === "y" ? "y" : "x", true) };
    }

    const hit = locate(state.doc.root, id);
    if (!hit) return null;
    if (hit.parent && editor.isLocked(hit.parent.id)) return null;
    const parentEl = hit.parent ? elementOf(hit.parent.id) : null;
    const axis = hit.parent ? axisOf(parentEl) : "y";
    const after = axis === "y" ? event.clientY > rect.top + rect.height / 2 : event.clientX > rect.left + rect.width / 2;
    return { parentId: hit.parent?.id ?? null, index: hit.index + (after ? 1 : 0), line: lineFor(rect, axis === "y" ? "y" : "x", after) };
}
function onDragOver(event) {
    if (!state.drag) return;
    event.preventDefault();
    event.dataTransfer.dropEffect = state.drag.kind === "move" ? "move" : "copy";
    hint.value = computeDrop(event);
}
function onDrop(event) {
    if (!state.drag) return;
    event.preventDefault();
    const target = computeDrop(event) || hint.value;
    const drag = state.drag;
    state.drag = null;
    hint.value = null;
    if (!target) return;
    if (drag.kind === "new") editor.insert(createFromLibrary(drag.entry), target.parentId, target.index);
    else if (drag.kind === "move") editor.move(drag.id, target.parentId, target.index);
}
function startMove(event, id) {
    if (editor.isLocked(id)) {
        event.preventDefault();
        return;
    }
    state.drag = { kind: "move", id };
    event.dataTransfer.effectAllowed = "move";
    event.dataTransfer.setData("text/plain", "lp-move");
    const element = elementOf(id);
    if (element) event.dataTransfer.setDragImage(element, 20, 20);
}

// ---- canvas events --------------------------------------------------------------------
function onClick(event) {
    if (event.target.closest(".lpe-layer, .lpe-add")) return;
    if (event.target.closest("[contenteditable='true']")) return;
    event.preventDefault();
    const element = event.target.closest("[data-lp-id]");
    editor.select(element?.dataset.lpId || null, event.ctrlKey || event.metaKey || event.shiftKey);
}
function onDblClick(event) {
    const element = event.target.closest("[data-lp-id]");
    if (!element) return;
    const node = findNode(state.doc.root, element.dataset.lpId);
    if (node && inlineTypes.includes(node.type) && !editor.isLocked(node.id)) {
        editor.select(node.id);
        lp.editingId = node.id;
    }
}
function onContextMenu(event) {
    event.preventDefault();
    const element = event.target.closest("[data-lp-id]");
    if (!element) return;
    if (!state.selected.includes(element.dataset.lpId)) editor.select(element.dataset.lpId);
    const r = frame.value.getBoundingClientRect();
    state.menu = { x: r.left + event.clientX * zoom.value, y: r.top + event.clientY * zoom.value };
}
function onMouseOver(event) {
    if (state.drag) return;
    state.hovered = event.target.closest?.("[data-lp-id]")?.dataset.lpId || null;
}
const swallow = (event) => {
    if (event.target.closest?.(".lpe-layer, .lpe-add")) return;
    event.preventDefault();
};

function onLoad() {
    frameDoc = frame.value.contentDocument;
    frameDoc.getElementById("lp-base").textContent = landingCss;
    frameDoc.getElementById("lp-fonts").href = fontsHref.value;
    const view = frameDoc.defaultView;
    frameDoc.addEventListener("click", onClick, true);
    frameDoc.addEventListener("dblclick", onDblClick);
    frameDoc.addEventListener("contextmenu", onContextMenu);
    frameDoc.addEventListener("mouseover", onMouseOver);
    frameDoc.addEventListener("mouseleave", () => { state.hovered = null; });
    frameDoc.addEventListener("submit", swallow, true);
    frameDoc.addEventListener("dragover", onDragOver);
    frameDoc.addEventListener("drop", onDrop);
    frameDoc.addEventListener("dragleave", (event) => { if (!event.relatedTarget) hint.value = null; });
    frameDoc.addEventListener("dragend", () => { state.drag = null; hint.value = null; });
    frameDoc.addEventListener("keydown", (event) => emit("key", event));
    view.addEventListener("scroll", refresh, { passive: true });
    view.addEventListener("resize", refresh);
    mount.value = frameDoc.getElementById("lp-canvas");
    const observer = new MutationObserver(refresh);
    observer.observe(mount.value, { subtree: true, childList: true, attributes: true, characterData: true });
    frameDoc.fonts?.addEventListener?.("loadingdone", refresh);
    view.addEventListener("load", refresh);
    nextTick(refresh);
}

let resizeObserver;
onMounted(() => {
    resizeObserver = new ResizeObserver(([entry]) => {
        stageSize.width = entry.contentRect.width;
        stageSize.height = entry.contentRect.height;
        refresh();
    });
    resizeObserver.observe(stage.value);
    window.addEventListener("dragend", () => { state.drag = null; hint.value = null; });
});
onBeforeUnmount(() => resizeObserver?.disconnect());

function scrollIntoView(id) {
    elementOf(id)?.scrollIntoView({ behavior: "smooth", block: "center" });
}
defineExpose({ scrollIntoView });
watch(() => state.selected[0], (id, old) => {
    if (!id || id === old) return;
    nextTick(() => {
        const r = rectOf(id);
        if (r && (r.bottom < 0 || r.top > frameHeight.value)) scrollIntoView(id);
    });
});
function addSection() {
    editor.insert(createFromLibrary({ type: "section" }), null, state.doc.root.length, "Add section");
}
</script>

<template>
    <div ref="stage" class="cv-stage" :class="{ 'is-device': state.device !== 'desktop' }" @dragover.prevent>
        <div class="cv-frame-wrap" :style="{ width: frameWidth * zoom + 'px', height: stageSize.height + 'px' }">
            <iframe ref="frame" class="cv-frame" title="Page canvas" :srcdoc="srcdoc" :style="{ width: frameWidth + 'px', height: frameHeight + 'px', transform: `scale(${zoom})` }" @load="onLoad"></iframe>
        </div>
        <span v-if="state.device !== 'desktop' || zoom < 1" class="cv-size">{{ frameWidth }}px{{ zoom < 1 ? ` · ${Math.round(zoom * 100)}%` : "" }}</span>
    </div>

    <Teleport v-if="mount" :to="mount">
        <PageRenderer :root="state.doc.root" :design="state.design" :settings="state.settings">
            <div v-if="!state.doc.root.length" class="lpe-empty" data-lp-root-empty>
                <div><strong>Your page is empty</strong>Drag elements from the left panel and drop them here,<br />or start from a template.</div>
            </div>
            <div class="lpe-add">
                <button type="button" @click="addSection"><Plus :size="18" /> Add section</button>
                <button type="button" @click="state.leftTab = 'library'"><LayoutTemplate :size="18" /> Templates & blocks</button>
            </div>
        </PageRenderer>
        <div class="lpe-layer">
            <template v-if="hoverRect && !state.drag">
                <div class="lpe-hover" :style="boxStyle(hoverRect)"></div>
                <div class="lpe-tag" :style="{ top: hoverRect.top + 'px', left: hoverRect.left + 'px' }">{{ hoverLabel }}</div>
            </template>
            <div v-for="item in selection" :key="item.id" :class="['lpe-sel', item.node.type === 'section' && 'is-section', item.locked && 'is-locked']" :style="boxStyle(item.rect)">
                <div v-if="item.id === state.selected[0] && !state.drag" :class="['lpe-bar', item.rect.top < 26 && 'is-below']" :style="item.rect.top < 26 ? { top: '100%' } : { bottom: '100%' }">
                    <button v-if="!item.locked" type="button" draggable="true" title="Drag to move" @dragstart="startMove($event, item.id)"><GripVertical :size="14" /></button>
                    <Lock v-else :size="13" style="margin:0 4px" />
                    <span>{{ item.label }}</span>
                    <button type="button" title="Select parent" @click.stop="editor.selectParent()"><ArrowUp :size="14" /></button>
                    <button type="button" title="Duplicate (Ctrl+D)" @click.stop="editor.duplicate()"><Copy :size="14" /></button>
                    <button v-if="!item.locked" type="button" title="Delete (Del)" @click.stop="editor.remove()"><Trash2 :size="14" /></button>
                </div>
            </div>
            <div v-if="hint?.line" :class="['lpe-line', hint.line.vertical && 'is-v']" :style="boxStyle(hint.line)"></div>
            <div v-if="hint?.into" class="lpe-into" :style="boxStyle(hint.into)"></div>
            <div v-if="editingRect" class="lpe-rte" :style="{ top: editingRect.top + 'px', left: editingRect.left + 'px' }" @mousedown.prevent>
                <button type="button" title="Bold" @click="rte('bold')"><Bold :size="15" /></button>
                <button type="button" title="Italic" @click="rte('italic')"><Italic :size="15" /></button>
                <button type="button" title="Underline" @click="rte('underline')"><Underline :size="15" /></button>
                <button type="button" title="Heading" @click="rte('formatBlock', 'h2')"><Heading2 :size="15" /></button>
                <button type="button" title="Sub heading" @click="rte('formatBlock', 'h3')"><Heading3 :size="15" /></button>
                <button type="button" title="Bullet list" @click="rte('insertUnorderedList')"><List :size="15" /></button>
                <button type="button" title="Numbered list" @click="rte('insertOrderedList')"><ListOrdered :size="15" /></button>
                <button type="button" title="Link" @click="rte('createLink')"><Link2 :size="15" /></button>
                <button type="button" title="Clear formatting" @click="rte('removeFormat'); rte('formatBlock', 'p')"><RemoveFormatting :size="15" /></button>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.cv-stage { position: relative; display: flex; min-width: 0; min-height: 0; flex: 1; justify-content: center; overflow: hidden; background: #e9edf2; }
.cv-stage.is-device { padding-top: 0; }
.cv-frame-wrap { position: relative; flex: 0 0 auto; overflow: hidden; background: #fff; box-shadow: 0 0 0 1px #d6dde6, 0 10px 40px rgba(15, 23, 42, .08); transition: width .25s ease; }
.cv-frame { position: absolute; top: 0; left: 0; border: 0; background: #fff; transform-origin: 0 0; }
.cv-size { position: absolute; right: 12px; bottom: 10px; border-radius: 99px; background: rgba(15, 23, 42, .75); color: #fff; padding: 3px 10px; font-size: 11px; font-weight: 600; pointer-events: none; }
</style>
