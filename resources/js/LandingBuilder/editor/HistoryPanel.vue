<script setup>
// Undo history of this session + saved revisions on the server (restore any of them).
import { onMounted, ref } from "vue";
import Swal from "sweetalert2";
import { History, RotateCcw, X } from "@lucide/vue";
import { get } from "../core/api";
import { toast, useEditor } from "./useEditor";

const emit = defineEmits(["close"]);
const editor = useEditor();
const tab = ref("actions");
const revisions = ref([]);
const loading = ref(false);
async function load() {
    loading.value = true;
    try { revisions.value = await get(`/admin/landing-pages/${editor.state.page.id}/revisions`); } catch (error) { toast(error.message, "error"); }
    loading.value = false;
}
onMounted(load);
async function restore(revision) {
    const answer = await Swal.fire({ title: "Restore this revision?", text: `${revision.label} — ${new Date(revision.created_at).toLocaleString()}. You can undo this.`, icon: "question", showCancelButton: true, confirmButtonText: "Restore", confirmButtonColor: "#16745b" });
    if (!answer.isConfirmed) return;
    await editor.restoreRevision(revision.id);
    emit("close");
}
</script>

<template>
    <div class="md-backdrop" @click.self="emit('close')">
        <section class="md md-narrow" role="dialog" aria-modal="true" aria-label="History">
            <header class="md-head"><h2>History & revisions</h2><button type="button" class="md-x" aria-label="Close" @click="emit('close')"><X :size="18" /></button></header>
            <div class="lb-tabs" style="margin:0 20px">
                <button :class="{ active: tab === 'actions' }" @click="tab = 'actions'">This session</button>
                <button :class="{ active: tab === 'revisions' }" @click="tab = 'revisions'">Saved revisions</button>
            </div>
            <div class="md-body md-list">
                <template v-if="tab === 'actions'">
                    <p v-if="!editor.history.past.length && !editor.history.future.length" class="ctl-help">No changes yet in this session.</p>
                    <button v-for="(step, index) in editor.history.future.slice().reverse()" :key="'f' + index" type="button" class="md-step is-future" @click="editor.redo()">↷ {{ step.label }}</button>
                    <div v-if="editor.history.past.length" class="md-step is-current">● Current state</div>
                    <button v-for="(step, index) in editor.history.past.slice().reverse()" :key="'p' + index" type="button" class="md-step" :title="'Go back to before: ' + step.label" @click="editor.jumpTo(editor.history.past.length - 1 - index)">↶ {{ step.label }}</button>
                </template>
                <template v-else>
                    <p v-if="loading" class="ctl-help">Loading…</p>
                    <p v-else-if="!revisions.length" class="ctl-help">No saved revisions yet. A revision is kept on every manual save, publish and every 10 minutes of autosave.</p>
                    <div v-for="revision in revisions" :key="revision.id" class="md-rev">
                        <History :size="16" />
                        <div><strong>{{ revision.label }}</strong><small>{{ new Date(revision.created_at).toLocaleString() }}{{ revision.user ? " · " + revision.user.name : "" }}</small></div>
                        <button type="button" class="ctl-btn" @click="restore(revision)"><RotateCcw :size="14" /> Restore</button>
                    </div>
                </template>
            </div>
        </section>
    </div>
</template>
