<script setup>
import { ref } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import AdminLayout from "../Components/AdminLayout.vue";
import SummernoteEditor from "../Components/SummernoteEditor.vue";

defineProps({ blocks: Array });
const editing = ref(null);
const form = useForm({ title: "", description: "", image: null });

function openForm(block = {}) {
    editing.value = block;
    form.title = block.title ?? "";
    form.description = block.description ?? "";
    form.image = null;
    form.clearErrors();
}

function save() {
    const id = editing.value.id;
    form.transform((data) => id ? { ...data, _method: "PATCH" } : data)
        .post(id ? `/admin/mission-vision/${id}` : "/admin/mission-vision", {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => { editing.value = null; },
        });
}

function remove(block) {
    if (!window.confirm(`Delete “${block.title}” from Mission & Vision?`)) return;
    router.delete(`/admin/mission-vision/${block.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Mission & Vision" />
    <AdminLayout title="Mission & Vision">
        <div class="page-heading mission-actions">
            <div>
                <h1>Mission &amp; Vision</h1>
                <p>Blocks appear in the order shown below. Image placement alternates on the storefront.</p>
            </div>
            <div class="mission-actions">
                <a v-if="blocks.length" class="btn" href="/policies/mission-vision" target="_blank" rel="noopener">View page</a>
                <button class="btn primary" type="button" :disabled="!!editing" @click="openForm()">Add block</button>
            </div>
        </div>

        <form v-if="editing" :key="editing.id ?? 'new'" class="panel form-panel mission-editor" @submit.prevent="save">
            <h2>{{ editing.id ? 'Edit block' : 'Add block' }}</h2>
            <div class="field">
                <label for="mission-title">Title</label>
                <input id="mission-title" v-model="form.title" maxlength="150" required />
                <p v-if="form.errors.title" class="field-error">{{ form.errors.title }}</p>
            </div>
            <SummernoteEditor id="mission-description" label="Description" v-model="form.description" :disabled="form.processing" />
            <p v-if="form.errors.description" class="field-error">{{ form.errors.description }}</p>
            <div class="field">
                <label for="mission-image">{{ editing.id ? 'Replace image' : 'Image' }}</label>
                <input id="mission-image" type="file" accept="image/jpeg,image/png,image/webp" :required="!editing.id"
                    @change="form.image = $event.target.files?.[0] ?? null" />
                <p v-if="form.errors.image" class="field-error">{{ form.errors.image }}</p>
            </div>
            <div class="mission-actions">
                <button class="btn primary" :disabled="form.processing">{{ form.processing ? 'Saving…' : 'Save block' }}</button>
                <button class="btn" type="button" :disabled="form.processing" @click="editing = null">Cancel</button>
            </div>
        </form>

        <div v-if="blocks.length" class="mission-list">
            <article v-for="block in blocks" :key="block.id" class="panel mission-item">
                <img :src="block.image" alt="" />
                <h2>{{ block.title }}</h2>
                <div class="mission-actions">
                    <button class="btn" type="button" :disabled="!!editing" @click="openForm(block)">Edit</button>
                    <button class="btn" type="button" :disabled="!!editing" @click="remove(block)">Delete</button>
                </div>
            </article>
        </div>
        <p v-else-if="!editing" class="panel form-panel">No blocks yet.</p>
    </AdminLayout>
</template>

<style scoped>
.mission-actions { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .65rem; }
.mission-editor, .mission-list { display: grid; gap: 1rem; }
.mission-editor { margin-bottom: 1rem; }
.mission-item { display: flex; align-items: center; flex-wrap: wrap; gap: 1rem; padding: 1rem; }
.mission-item img { width: 72px; height: 72px; border-radius: 8px; object-fit: cover; }
.mission-item h2 { flex: 1; min-width: 8rem; overflow-wrap: anywhere; }
.mission-item h2, .mission-editor h2 { font-weight: 700; }
</style>
