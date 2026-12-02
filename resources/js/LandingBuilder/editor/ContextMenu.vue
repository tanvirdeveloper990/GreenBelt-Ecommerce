<script setup>
import { computed, onBeforeUnmount, onMounted } from "vue";
import { useEditor } from "./useEditor";

const editor = useEditor();
const { state } = editor;
const node = computed(() => editor.selectedNode.value);
const style = computed(() => ({ left: Math.min(state.menu.x, window.innerWidth - 230) + "px", top: Math.min(state.menu.y, window.innerHeight - 440) + "px" }));
const close = () => { state.menu = null; };
function run(action) {
    close();
    action();
}
const items = computed(() => {
    if (!node.value) return [];
    const id = node.value.id;
    const locked = editor.isLocked(id);
    return [
        ["Edit", () => { state.inspectorTab = "content"; }, "Enter"],
        ["Duplicate", () => editor.duplicate(), "Ctrl+D"],
        ["Copy", () => editor.copy(), "Ctrl+C"],
        ["Paste", () => editor.paste(), "Ctrl+V"],
        ["Copy style", () => editor.copyStyle()],
        ["Paste style", () => editor.pasteStyle(), "", locked],
        "-",
        ["Select parent", () => editor.selectParent(), "", !editor.state.selected.length],
        [node.value.hidden ? "Show" : "Hide", () => editor.toggleFlag(id, "hidden")],
        [node.value.locked ? "Unlock" : "Lock", () => editor.toggleFlag(id, "locked")],
        "-",
        node.value.type === "global" ? ["Edit global component", () => editor.editGlobal(id)] : ["Save as global component", () => editor.saveAsGlobal(id)],
        node.value.type === "global" ? ["Unlink global component", () => editor.unlinkGlobal(id)] : null,
        ["Save as template", () => editor.saveAsTemplate("section", id)],
        "-",
        ["Delete", () => editor.remove(), "Del", locked, true],
    ].filter(Boolean);
});
const onKey = (event) => { if (event.key === "Escape") close(); };
onMounted(() => window.addEventListener("keydown", onKey));
onBeforeUnmount(() => window.removeEventListener("keydown", onKey));
</script>

<template>
    <div class="cm-backdrop" @click="close" @contextmenu.prevent="close">
        <div class="cm" :style="style" role="menu" @click.stop>
            <template v-for="(item, index) in items" :key="index">
                <hr v-if="item === '-'" />
                <button v-else type="button" role="menuitem" :disabled="item[3]" :class="{ danger: item[4] }" @click="run(item[1])"><span>{{ item[0] }}</span><kbd v-if="item[2]">{{ item[2] }}</kbd></button>
            </template>
        </div>
    </div>
</template>
