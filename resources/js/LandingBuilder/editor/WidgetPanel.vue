<script setup>
import { computed, ref } from "vue";
import { ChevronDown, Search } from "@lucide/vue";
import { createFromLibrary, entryIcon, entryLabel, library } from "../core/widgets";
import { editorIcon } from "./editorIcons";
import { useEditor } from "./useEditor";

const editor = useEditor();
const query = ref("");
const collapsed = ref({});
const groups = computed(() => {
    const term = query.value.trim().toLowerCase();
    return library.map((group) => ({
        ...group,
        items: group.items.filter((entry) => !term || entryLabel(entry).toLowerCase().includes(term) || (entry.type || "").includes(term)),
    })).filter((group) => group.items.length);
});
function dragStart(event, entry) {
    editor.state.drag = { kind: "new", entry };
    event.dataTransfer.effectAllowed = "copy";
    event.dataTransfer.setData("text/plain", "lp-new");
}
function add(entry) {
    editor.insert(createFromLibrary(entry));
}
</script>

<template>
    <div class="wp">
        <label class="wp-search"><Search :size="15" /><input v-model="query" type="search" placeholder="Search elements…" /></label>
        <div class="wp-scroll">
            <section v-for="group in groups" :key="group.key" class="wp-group">
                <button type="button" class="wp-group-head" @click="collapsed[group.key] = !collapsed[group.key]">
                    {{ group.label }} <ChevronDown :size="15" :class="{ turned: collapsed[group.key] && !query }" />
                </button>
                <div v-show="!collapsed[group.key] || query" class="wp-grid">
                    <button v-for="entry in group.items" :key="entry.type + (entry.preset || '') + entryLabel(entry)" type="button" class="wp-item" draggable="true"
                        :title="`Drag into the page, or click to add`" @dragstart="dragStart($event, entry)" @dragend="editor.state.drag = null" @click="add(entry)">
                        <component :is="editorIcon(entryIcon(entry))" :size="20" />
                        <span>{{ entryLabel(entry) }}</span>
                    </button>
                </div>
            </section>
            <p v-if="!groups.length" class="wp-empty">No element matches “{{ query }}”.</p>
        </div>
    </div>
</template>

<style scoped>
.wp { display: flex; min-height: 0; flex: 1; flex-direction: column; }
.wp-search { display: flex; align-items: center; gap: 8px; margin: 12px; border: 1px solid #e2e8f0; border-radius: 9px; background: #f8fafc; padding: 0 10px; color: #94a3b8; }
.wp-search:focus-within { border-color: #2563eb; background: #fff; }
.wp-search input { width: 100%; height: 34px; border: 0; background: transparent; outline: none; font-size: 13px; color: #0f172a; }
.wp-scroll { min-height: 0; flex: 1; overflow-y: auto; padding: 0 12px 16px; }
.wp-group + .wp-group { margin-top: 6px; }
.wp-group-head { display: flex; width: 100%; align-items: center; justify-content: space-between; border: 0; background: none; padding: 8px 2px; color: #334155; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; cursor: pointer; }
.wp-group-head svg { transition: transform .2s; }
.wp-group-head svg.turned { transform: rotate(-90deg); }
.wp-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
.wp-item { display: flex; min-height: 74px; flex-direction: column; align-items: center; justify-content: center; gap: 7px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; padding: 8px 4px; color: #475569; font-size: 11px; font-weight: 600; line-height: 1.2; text-align: center; cursor: grab; transition: border-color .15s, color .15s, box-shadow .15s, transform .15s; user-select: none; }
.wp-item:hover { border-color: #2563eb; color: #2563eb; box-shadow: 0 4px 14px rgba(37, 99, 235, .12); transform: translateY(-1px); }
.wp-item:active { cursor: grabbing; }
.wp-empty { padding: 20px 4px; color: #94a3b8; font-size: 13px; text-align: center; }
</style>
