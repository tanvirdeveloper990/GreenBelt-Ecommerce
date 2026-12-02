<script setup>
import { computed, ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import Swal from "sweetalert2";
import { ArrowLeft, Component as ComponentIcon, Copy, Eye, FilePlus2, Pencil, Search, Trash2 } from "@lucide/vue";
import AdminLayout from "../Components/AdminLayout.vue";
import LandingTemplateGallery from "../Components/LandingTemplateGallery.vue";

const props = defineProps({ templates: Array, categories: Object, components: Array });
const tab = ref("page");
const category = ref("");
const search = ref("");
const list = computed(() => props.templates.filter((t) => t.kind === tab.value && (!category.value || t.category === category.value) && (!search.value || t.name.toLowerCase().includes(search.value.toLowerCase()))));
const usedCategories = computed(() => [...new Set(props.templates.filter((t) => t.kind === "page").map((t) => t.category))]);

async function rename(template) {
    const { value } = await Swal.fire({
        title: "Edit template",
        html: `<input id="tn" class="swal2-input" value="${template.name.replace(/"/g, "&quot;")}" placeholder="Name"><input id="tt" class="swal2-input" value="${(template.thumbnail || "").replace(/"/g, "&quot;")}" placeholder="Thumbnail image URL (optional)">`,
        showCancelButton: true, confirmButtonText: "Save", confirmButtonColor: "#16745b",
        preConfirm: () => ({ name: document.getElementById("tn").value.trim(), thumbnail: document.getElementById("tt").value.trim() }),
    });
    if (value?.name) router.put(`/admin/landing-templates/${template.id}`, { name: value.name, thumbnail: value.thumbnail, category: template.category, description: template.description }, { preserveScroll: true });
}
function duplicate(template) {
    router.post(`/admin/landing-templates/${template.id}/duplicate`, {}, { preserveScroll: true });
}
async function remove(template) {
    const answer = await Swal.fire({ title: "Delete this template?", text: template.name, icon: "warning", showCancelButton: true, confirmButtonText: "Delete", confirmButtonColor: "#b42318" });
    if (answer.isConfirmed) router.delete(`/admin/landing-templates/${template.id}`, { preserveScroll: true });
}
async function removeComponent(component) {
    const answer = await Swal.fire({ title: "Delete this global component?", text: "Pages that use it will show nothing in its place.", icon: "warning", showCancelButton: true, confirmButtonText: "Delete", confirmButtonColor: "#b42318" });
    if (answer.isConfirmed) router.delete(`/admin/landing-components/${component.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Landing page templates" />
    <AdminLayout title="Landing page templates">
        <div class="page-heading">
            <div>
                <Link href="/admin/landing-pages" class="lt-back"><ArrowLeft :size="16" /> All landing pages</Link>
                <h1>Template library</h1>
                <p>Preview a design and start a new page from it in one click. Everything stays fully editable.</p>
            </div>
            <Link href="/admin/landing-pages/create" class="btn primary"><FilePlus2 :size="18" />Blank page</Link>
        </div>
        <section class="panel lt">
            <div class="lt-bar">
                <div class="lt-tabs">
                    <button :class="{ active: tab === 'page' }" @click="tab = 'page'">Page templates</button>
                    <button :class="{ active: tab === 'section' }" @click="tab = 'section'">Section templates</button>
                    <button :class="{ active: tab === 'components' }" @click="tab = 'components'">Global components</button>
                </div>
                <div v-if="tab !== 'page'" class="lt-filters">
                    <label class="admin-search"><Search :size="16" /><input v-model="search" type="search" placeholder="Search templates" /></label>
                    <select v-if="tab === 'page'" v-model="category" aria-label="Category"><option value="">All categories</option><option v-for="key in usedCategories" :key="key" :value="key">{{ categories[key] || key }}</option></select>
                </div>
            </div>

            <div v-if="tab === 'components'" class="lt-grid">
                <p v-if="!components.length" class="lt-empty">No global components yet. In the builder, right-click an element and choose “Save as global component”.</p>
                <article v-for="component in components" :key="component.id" class="lt-card">
                    <div class="lt-thumb purple"><ComponentIcon :size="34" /></div>
                    <strong>{{ component.name }}</strong>
                    <small>Updated {{ new Date(component.updated_at).toLocaleDateString() }}</small>
                    <div class="lt-actions"><button class="btn secondary" @click="removeComponent(component)"><Trash2 :size="15" /> Delete</button></div>
                </article>
            </div>
            <LandingTemplateGallery v-else-if="tab === 'page'" :templates="templates" :categories="categories" @use="(t) => router.visit(`/admin/landing-pages/create?template=${t.id}`)" />
            <div v-else class="lt-grid">
                <p v-if="!list.length" class="lt-empty">{{ tab === "section" ? "No section templates yet. In the builder, right-click a section and choose “Save as template”." : "No templates match." }}</p>
                <article v-for="template in list" :key="template.id" class="lt-card">
                    <div class="lt-thumb" :style="template.thumbnail ? { backgroundImage: `url(${template.thumbnail})` } : {}"><span v-if="!template.thumbnail">{{ template.name[0] }}</span></div>
                    <strong>{{ template.name }}</strong>
                    <small>{{ categories[template.category] || template.category }} · {{ template.is_system ? "Built-in" : "Saved by you" }}</small>
                    <p v-if="template.description">{{ template.description }}</p>
                    <div class="lt-actions">
                        <a :href="`/admin/landing-templates/${template.id}/preview`" target="_blank" class="btn secondary"><Eye :size="15" /> Preview</a>
                        <Link v-if="template.kind === 'page'" :href="`/admin/landing-pages/create?template=${template.id}`" class="btn primary">Use template</Link>
                        <button class="lt-icon" title="Duplicate to My Templates" @click="duplicate(template)"><Copy :size="15" /></button>
                        <button v-if="!template.is_system" class="lt-icon" title="Edit" @click="rename(template)"><Pencil :size="15" /></button>
                        <button v-if="!template.is_system" class="lt-icon danger" title="Delete" @click="remove(template)"><Trash2 :size="15" /></button>
                    </div>
                </article>
            </div>
        </section>
    </AdminLayout>
</template>

<style scoped>
.lt-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 8px; color: #16745b; font-size: 13px; font-weight: 600; text-decoration: none; }
.lt { padding: 18px; }
.lt-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
.lt-tabs { display: flex; gap: 4px; border-radius: 10px; background: #f1f5f9; padding: 3px; }
.lt-tabs button { border: 0; border-radius: 8px; background: none; padding: 8px 14px; color: #475569; font-weight: 700; font-size: 13px; cursor: pointer; }
.lt-tabs button.active { background: #fff; color: #0f172a; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
.lt-filters { display: flex; gap: 8px; }
.lt-filters select { height: 40px; border: 1px solid #d1d5db; border-radius: 10px; padding: 0 10px; }
.lt-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
.lt-card { display: grid; align-content: start; gap: 4px; border: 1px solid #e5e7eb; border-radius: 14px; background: #fff; padding: 12px; }
.lt-card strong { color: #0f172a; font-size: 15px; }
.lt-card small { color: #64748b; font-size: 12px; }
.lt-card p { margin: 4px 0 0; color: #64748b; font-size: 12.5px; }
.lt-thumb { display: grid; height: 160px; margin-bottom: 8px; place-items: center; border-radius: 10px; background: linear-gradient(135deg, #0f172a, #16745b) center/cover; color: #fff; font-size: 44px; font-weight: 800; }
.lt-thumb.purple { background: #f5f3ff; color: #7c3aed; }
.lt-actions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
.lt-actions .btn { height: 36px; padding: 0 12px; font-size: 13px; }
.lt-icon { display: grid; width: 36px; height: 36px; place-items: center; border: 1px solid #e5e7eb; border-radius: 9px; background: #fff; color: #475569; cursor: pointer; }
.lt-icon.danger:hover { border-color: #b42318; color: #b42318; }
.lt-empty { grid-column: 1 / -1; padding: 40px; color: #64748b; text-align: center; }
</style>
