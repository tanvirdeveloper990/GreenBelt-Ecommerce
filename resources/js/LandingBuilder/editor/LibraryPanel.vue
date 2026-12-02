<script setup>
// Templates & reusable parts: page templates (import), section templates and global components.
import { computed, ref } from "vue";
import Swal from "sweetalert2";
import { Component as ComponentIcon, Download, Eye, Plus, Trash2 } from "@lucide/vue";
import { del } from "../core/api";
import { toast, useEditor } from "./useEditor";

const editor = useEditor();
const { state } = editor;
const tab = ref("sections");
const category = ref("");
const pages = computed(() => state.templates.filter((t) => t.kind === "page" && (!category.value || t.category === category.value)));
const sections = computed(() => state.templates.filter((t) => t.kind === "section"));
const categories = computed(() => [...new Set(state.templates.filter((t) => t.kind === "page").map((t) => t.category))]);

async function importPage(template) {
    const answer = await Swal.fire({
        title: `Use “${template.name}”?`, text: "Add its sections to the end of this page, or replace everything on the page.", icon: "question",
        showDenyButton: true, showCancelButton: true, confirmButtonText: "Add to page", denyButtonText: "Replace page", confirmButtonColor: "#16745b", denyButtonColor: "#b42318",
    });
    if (answer.isConfirmed) editor.insertTemplate(template, "append");
    if (answer.isDenied) editor.insertTemplate(template, "replace");
}
async function removeTemplate(template) {
    const answer = await Swal.fire({ title: "Delete this template?", text: template.name, icon: "warning", showCancelButton: true, confirmButtonText: "Delete", confirmButtonColor: "#b42318" });
    if (!answer.isConfirmed) return;
    try {
        await del(`/admin/landing-templates/${template.id}`);
        state.templates = state.templates.filter((t) => t.id !== template.id);
        toast("Template deleted");
    } catch (error) {
        toast(error.message, "error");
    }
}
</script>

<template>
    <div class="lb">
        <div class="lb-tabs">
            <button :class="{ active: tab === 'sections' }" @click="tab = 'sections'">Sections</button>
            <button :class="{ active: tab === 'pages' }" @click="tab = 'pages'">Pages</button>
            <button :class="{ active: tab === 'globals' }" @click="tab = 'globals'">Global</button>
        </div>
        <div class="lb-scroll">
            <template v-if="tab === 'pages'">
                <select v-model="category" class="lb-select"><option value="">All categories</option><option v-for="key in categories" :key="key" :value="key">{{ editor.templateCategories[key] || key }}</option></select>
                <div v-for="template in pages" :key="template.id" class="lb-card">
                    <div class="lb-thumb" :style="template.thumbnail ? { backgroundImage: `url(${template.thumbnail})` } : {}"><span v-if="!template.thumbnail">{{ template.name[0] }}</span></div>
                    <div class="lb-info"><strong>{{ template.name }}</strong><small>{{ editor.templateCategories[template.category] || template.category }}</small></div>
                    <div class="lb-actions">
                        <a :href="`/admin/landing-templates/${template.id}/preview`" target="_blank" title="Preview"><Eye :size="15" /></a>
                        <button type="button" title="Import" @click="importPage(template)"><Download :size="15" /></button>
                        <button v-if="!template.is_system" type="button" title="Delete" @click="removeTemplate(template)"><Trash2 :size="15" /></button>
                    </div>
                </div>
                <button type="button" class="lb-save" @click="editor.saveAsTemplate('page')"><Plus :size="15" /> Save this page as a template</button>
            </template>

            <template v-else-if="tab === 'sections'">
                <p v-if="!sections.length" class="lb-help">Right-click any section or element on the page and choose “Save as template” to reuse it here.</p>
                <div v-for="template in sections" :key="template.id" class="lb-card">
                    <div class="lb-info"><strong>{{ template.name }}</strong><small>{{ template.is_system ? "Built-in section" : "Saved section" }}</small></div>
                    <div class="lb-actions">
                        <a :href="`/admin/landing-templates/${template.id}/preview`" target="_blank" title="Preview"><Eye :size="15" /></a>
                        <button type="button" title="Insert" @click="editor.insertTemplate(template)"><Plus :size="15" /></button>
                        <button v-if="!template.is_system" type="button" title="Delete" @click="removeTemplate(template)"><Trash2 :size="15" /></button>
                    </div>
                </div>
            </template>

            <template v-else>
                <p class="lb-help">Global components look the same on every page. Edit one and every page using it updates. Right-click an element → “Save as global component”.</p>
                <div v-for="item in state.componentList" :key="item.id" class="lb-card">
                    <ComponentIcon :size="18" style="color:#7c3aed;flex:0 0 auto" />
                    <div class="lb-info"><strong>{{ item.name }}</strong><small>Global component</small></div>
                    <div class="lb-actions">
                        <button type="button" title="Insert" @click="editor.insertGlobal(item.id)"><Plus :size="15" /></button>
                        <button type="button" title="Delete" @click="editor.deleteComponent(item.id)"><Trash2 :size="15" /></button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>

<style scoped>
.lb { display: flex; min-height: 0; flex: 1; flex-direction: column; }
.lb-tabs { display: flex; gap: 4px; margin: 12px 12px 6px; border-radius: 9px; background: #f1f5f9; padding: 3px; }
.lb-tabs button { flex: 1; height: 28px; border: 0; border-radius: 7px; background: none; color: #475569; font-size: 12px; font-weight: 700; cursor: pointer; }
.lb-tabs button.active { background: #fff; color: #0f172a; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
.lb-scroll { display: flex; min-height: 0; flex: 1; flex-direction: column; gap: 8px; overflow-y: auto; padding: 6px 12px 16px; }
.lb-select { height: 34px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0 8px; font-size: 13px; }
.lb-card { display: flex; align-items: center; gap: 10px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; padding: 8px; }
.lb-thumb { display: grid; width: 54px; height: 42px; flex: 0 0 54px; place-items: center; border-radius: 7px; background: linear-gradient(135deg, #0f172a, #16745b) center/cover; color: #fff; font-weight: 800; }
.lb-info { min-width: 0; flex: 1; }
.lb-info strong { display: block; overflow: hidden; color: #0f172a; font-size: 12.5px; text-overflow: ellipsis; white-space: nowrap; }
.lb-info small { color: #94a3b8; font-size: 11px; }
.lb-actions { display: flex; gap: 2px; }
.lb-actions a, .lb-actions button { display: grid; width: 26px; height: 26px; place-items: center; border: 0; border-radius: 6px; background: none; color: #64748b; cursor: pointer; }
.lb-actions a:hover, .lb-actions button:hover { background: #eff6ff; color: #2563eb; }
.lb-save { display: flex; align-items: center; justify-content: center; gap: 6px; height: 36px; border: 1px dashed #94a3b8; border-radius: 9px; background: #f8fafc; color: #334155; font-size: 12.5px; font-weight: 600; cursor: pointer; }
.lb-save:hover { border-color: #2563eb; color: #2563eb; }
.lb-help { margin: 0; color: #64748b; font-size: 12px; line-height: 1.5; }
</style>
