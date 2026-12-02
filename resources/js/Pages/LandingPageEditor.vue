<script setup>
// Full-screen visual page builder.
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import Swal from "sweetalert2";
import {
    ArrowLeft, Check, ChevronDown, CloudOff, Eye, History, Laptop, Layers, LayoutTemplate, LoaderCircle, Monitor, Palette,
    PanelLeftClose, PanelLeftOpen, Plus, Redo2, Rocket, Save, Settings, Smartphone, Tablet, Undo2, Component as ComponentIcon, X, Wand2, Bot,
} from "@lucide/vue";
import "../LandingBuilder/editor/editor.css";
import Canvas from "../LandingBuilder/editor/Canvas.vue";
import WidgetPanel from "../LandingBuilder/editor/WidgetPanel.vue";
import Navigator from "../LandingBuilder/editor/Navigator.vue";
import LibraryPanel from "../LandingBuilder/editor/LibraryPanel.vue";
import Inspector from "../LandingBuilder/editor/Inspector.vue";
import PageSettings from "../LandingBuilder/editor/PageSettings.vue";
import DesignSystem from "../LandingBuilder/editor/DesignSystem.vue";
import HistoryPanel from "../LandingBuilder/editor/HistoryPanel.vue";
import ContextMenu from "../LandingBuilder/editor/ContextMenu.vue";
import QuickCustomize from "../LandingBuilder/editor/QuickCustomize.vue";
import AiAssistant from "../LandingBuilder/editor/AiAssistant.vue";
import { createEditor } from "../LandingBuilder/editor/useEditor";
import { DEVICES, DEVICE_LABELS } from "../LandingBuilder/core/schema";

const props = defineProps({
    page: Object, content: Object, settings: Object, design: Object, components: Array, catalog: Object, categories: Array,
    templates: Array, templateCategories: Object, store: Object, canScripts: Boolean, ai: Object, stylePresets: Array,
});
const editor = createEditor(props);
const { state, history } = editor;
const canvas = ref(null);
const leftOpen = ref(true);
const publishMenu = ref(false);
const scheduleAt = ref("");
const deviceIcons = { desktop: Monitor, laptop: Laptop, tablet: Tablet, mobileLandscape: Smartphone, mobile: Smartphone };

const saveLabel = computed(() => {
    if (state.saving) return "Saving…";
    if (state.saveError) return "Not saved";
    if (state.dirty) return "Unsaved changes";
    return state.lastSaved ? "All changes saved" : "Saved";
});
const publishLabel = computed(() => (state.page.live ? "Update" : "Publish"));

async function publishNow() {
    publishMenu.value = false;
    await editor.publish();
}
async function schedule() {
    if (!scheduleAt.value) return;
    publishMenu.value = false;
    await editor.publish(new Date(scheduleAt.value).toISOString());
}
async function unpublish() {
    publishMenu.value = false;
    const answer = await Swal.fire({ title: "Unpublish this page?", text: "Customers will no longer be able to open it.", icon: "warning", showCancelButton: true, confirmButtonText: "Unpublish", confirmButtonColor: "#b42318" });
    if (answer.isConfirmed) editor.unpublish();
}
async function preview() {
    if (state.dirty) await editor.save("autosave");
    window.open(`/admin/landing-pages/${state.page.id}/preview`, "_blank");
}

// ---- keyboard shortcuts (work on the canvas and the panels) -------------------------
function typing(event) {
    const target = event.target;
    return target?.isContentEditable || ["INPUT", "TEXTAREA", "SELECT"].includes(target?.tagName);
}
function onKey(event) {
    const mod = event.ctrlKey || event.metaKey;
    const key = event.key.toLowerCase();
    if (mod && key === "s") {
        event.preventDefault();
        editor.save("save");
        return;
    }
    if (typing(event)) return;
    if (mod && key === "z" && !event.shiftKey) { event.preventDefault(); editor.undo(); }
    else if ((mod && key === "y") || (mod && key === "z" && event.shiftKey)) { event.preventDefault(); editor.redo(); }
    else if (mod && key === "c") { event.preventDefault(); editor.copy(); }
    else if (mod && key === "v") { event.preventDefault(); editor.paste(); }
    else if (mod && key === "d") { event.preventDefault(); editor.duplicate(); }
    else if (mod && key === "p") { event.preventDefault(); preview(); }
    else if ((key === "delete" || key === "backspace") && state.selected.length) { event.preventDefault(); editor.remove(); }
    else if (key === "escape") { state.menu ? (state.menu = null) : editor.select(null); }
    else if (key === "arrowup" && event.altKey) { event.preventDefault(); editor.selectParent(); }
}
function beforeUnload(event) {
    if (state.dirty || state.saving) {
        event.preventDefault();
        event.returnValue = "";
    }
}
onMounted(() => {
    window.addEventListener("keydown", onKey);
    window.addEventListener("beforeunload", beforeUnload);
    editor.checkBackup();
    // Pages created from a template open Quick Customize first.
    if (new URLSearchParams(window.location.search).get("quick") === "1") {
        state.modal = "quick";
        window.history.replaceState(window.history.state, "", window.location.pathname);
    }
});
onBeforeUnmount(() => {
    window.removeEventListener("keydown", onKey);
    window.removeEventListener("beforeunload", beforeUnload);
});
async function leave() {
    if (state.dirty) await editor.save("autosave");
}
</script>

<template>
    <Head :title="`Edit · ${state.page.title}`" />
    <div class="lpe" @click="publishMenu && (publishMenu = false)">
        <header class="lpe-top">
            <div class="lpe-top-left">
                <Link href="/admin/landing-pages" class="lpe-iconbtn" title="Back to landing pages" @click="leave"><ArrowLeft :size="18" /></Link>
                <button type="button" class="lpe-iconbtn" :title="leftOpen ? 'Hide panel' : 'Show panel'" @click="leftOpen = !leftOpen"><PanelLeftClose v-if="leftOpen" :size="18" /><PanelLeftOpen v-else :size="18" /></button>
                <div class="lpe-title">
                    <input v-model="state.page.title" aria-label="Page title" maxlength="200" />
                    <small :class="{ warn: state.dirty || state.saveError }">
                        <LoaderCircle v-if="state.saving" :size="12" class="spin" /><CloudOff v-else-if="state.saveError" :size="12" /><Check v-else-if="!state.dirty" :size="12" />
                        {{ saveLabel }} · /pages/{{ state.page.slug }}
                    </small>
                </div>
            </div>

            <div class="lpe-devices" role="group" aria-label="Device preview">
                <button v-for="device in DEVICES" :key="device" type="button" :class="{ active: state.device === device }" :title="DEVICE_LABELS[device]" @click="state.device = device">
                    <component :is="deviceIcons[device]" :size="17" :style="device === 'mobileLandscape' ? 'transform:rotate(90deg)' : ''" />
                </button>
            </div>

            <div class="lpe-top-right">
                <button type="button" class="lpe-iconbtn" title="Undo (Ctrl+Z)" :disabled="!history.past.length" @click="editor.undo()"><Undo2 :size="18" /></button>
                <button type="button" class="lpe-iconbtn" title="Redo (Ctrl+Y)" :disabled="!history.future.length" @click="editor.redo()"><Redo2 :size="18" /></button>
                <button type="button" class="lpe-btn" title="Quick customize: business, product, texts & colours" @click="state.modal = 'quick'"><Wand2 :size="16" /> Quick customize</button>
                <button v-if="ai?.available" type="button" class="lpe-iconbtn" title="AI assistant" @click="state.modal = 'ai'"><Bot :size="18" /></button>
                <button type="button" class="lpe-iconbtn" title="History & revisions" @click="state.modal = 'history'"><History :size="18" /></button>
                <button type="button" class="lpe-iconbtn" title="Global design system" @click="state.modal = 'design'"><Palette :size="18" /></button>
                <button type="button" class="lpe-iconbtn" title="Page settings" @click="state.modal = 'settings'"><Settings :size="18" /></button>
                <button type="button" class="lpe-iconbtn" title="Preview (Ctrl+P)" @click="preview"><Eye :size="18" /></button>
                <a v-if="state.page.live" :href="state.page.url" target="_blank" class="lpe-live" title="Open the live page">Live ↗</a>
                <button type="button" class="lpe-btn" :disabled="state.saving" title="Save draft (Ctrl+S)" @click="editor.save('save')"><Save :size="16" /> Save</button>
                <div class="lpe-publish" @click.stop>
                    <button type="button" class="lpe-btn primary" :disabled="state.saving" @click="publishNow"><Rocket :size="16" /> {{ publishLabel }}</button>
                    <button type="button" class="lpe-btn primary caret" aria-label="More publish options" @click="publishMenu = !publishMenu"><ChevronDown :size="16" /></button>
                    <div v-if="publishMenu" class="lpe-menu">
                        <p>Schedule publishing</p>
                        <input v-model="scheduleAt" type="datetime-local" class="ctl-input" />
                        <button type="button" class="ctl-btn primary" :disabled="!scheduleAt" @click="schedule">Schedule</button>
                        <hr />
                        <button type="button" class="ctl-btn" @click="editor.saveAsTemplate('page')">Save page as template</button>
                        <button v-if="state.page.live || state.page.status === 'scheduled'" type="button" class="ctl-btn danger" @click="unpublish">Unpublish</button>
                        <small v-if="state.page.status === 'scheduled' && !state.page.live" class="ctl-help">Scheduled for {{ new Date(state.page.publish_at).toLocaleString() }}</small>
                    </div>
                </div>
            </div>
        </header>

        <div v-if="state.editingComponent" class="lpe-banner">
            <ComponentIcon :size="16" /> Editing global component <strong>{{ state.editingComponent.name }}</strong> — changes apply to every page that uses it.
            <button type="button" class="ctl-btn primary" @click="editor.finishGlobal(true)">Save component & go back</button>
            <button type="button" class="ctl-btn" @click="editor.finishGlobal(false)"><X :size="14" /> Discard</button>
        </div>

        <div class="lpe-main">
            <aside v-show="leftOpen" class="lpe-left">
                <div class="lpe-left-tabs">
                    <button type="button" :class="{ active: state.leftTab === 'elements' }" @click="state.leftTab = 'elements'"><Plus :size="15" /> Elements</button>
                    <button type="button" :class="{ active: state.leftTab === 'navigator' }" @click="state.leftTab = 'navigator'"><Layers :size="15" /> Navigator</button>
                    <button type="button" :class="{ active: state.leftTab === 'library' }" @click="state.leftTab = 'library'"><LayoutTemplate :size="15" /> Library</button>
                </div>
                <WidgetPanel v-if="state.leftTab === 'elements'" />
                <Navigator v-else-if="state.leftTab === 'navigator'" />
                <LibraryPanel v-else />
            </aside>

            <Canvas ref="canvas" @key="onKey" />

            <aside class="lpe-right"><Inspector /></aside>
        </div>

        <PageSettings v-if="state.modal === 'settings'" @close="state.modal = null" />
        <DesignSystem v-if="state.modal === 'design'" @close="state.modal = null" />
        <HistoryPanel v-if="state.modal === 'history'" @close="state.modal = null" />
        <QuickCustomize v-if="state.modal === 'quick'" @close="state.modal = null" />
        <AiAssistant v-if="state.modal === 'ai'" @close="state.modal = null" />
        <ContextMenu v-if="state.menu" />
    </div>
</template>
