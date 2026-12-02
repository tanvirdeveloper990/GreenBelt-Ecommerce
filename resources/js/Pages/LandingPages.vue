<script setup>
import { computed, ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { CalendarClock, Copy, ExternalLink, Eye, EyeOff, LayoutTemplate, Lock, Pencil, Plus, Rocket, Search, Trash2, PanelsTopLeft } from "@lucide/vue";
import Swal from "sweetalert2";
import AdminLayout from "../Components/AdminLayout.vue";

const props = defineProps({ records: Object, filters: Object, counts: Object });
const search = ref(props.filters?.search || "");
const status = ref(props.filters?.status || "");
const sort = ref(props.filters?.sort || "updated");
const direction = ref(props.filters?.direction || "");
const selected = ref([]);
const total = computed(() => Object.values(props.counts || {}).reduce((sum, value) => sum + Number(value), 0));

function apply(extra = {}) {
    router.get("/admin/landing-pages", {
        search: search.value || undefined, status: status.value || undefined,
        sort: sort.value !== "updated" ? sort.value : undefined, direction: direction.value || undefined, ...extra,
    }, { preserveState: true, preserveScroll: true, replace: true });
}
function setStatus(value) { status.value = value; apply(); }
function sortBy(column) {
    direction.value = sort.value === column && direction.value !== "asc" ? "asc" : sort.value === column ? "desc" : (column === "title" ? "asc" : "desc");
    sort.value = column;
    apply();
}
const date = (value) => (value ? new Date(value).toLocaleString(undefined, { dateStyle: "medium", timeStyle: "short" }) : "—");

async function confirm(title, text, button, color = "#16745b") {
    const answer = await Swal.fire({ title, text, icon: "warning", showCancelButton: true, confirmButtonText: button, cancelButtonText: "Cancel", confirmButtonColor: color });
    return answer.isConfirmed;
}
const post = (page, action) => router.post(`/admin/landing-pages/${page.id}/${action}`, {}, { preserveScroll: true });
async function remove(page) {
    if (await confirm("Delete this landing page?", `“${page.title}” and its URL /pages/${page.slug} will stop working.`, "Yes, delete", "#b42318"))
        router.delete(`/admin/landing-pages/${page.id}`, { preserveScroll: true });
}
async function unpublish(page) {
    if (await confirm("Unpublish this page?", "Customers will no longer be able to open it.", "Unpublish")) post(page, "unpublish");
}
async function bulkDelete() {
    if (await confirm(`Delete ${selected.value.length} page(s)?`, "Their URLs will stop working.", "Delete", "#b42318"))
        router.post("/admin/landing-pages/bulk-delete", { ids: selected.value }, { preserveScroll: true, onSuccess: () => (selected.value = []) });
}
const allSelected = computed({
    get: () => props.records.data.length > 0 && props.records.data.every((page) => selected.value.includes(page.id)),
    set: (value) => { selected.value = value ? props.records.data.map((page) => page.id) : []; },
});
const statusLabel = (page) => (page.status === "published" ? "Published" : page.status === "scheduled" ? (page.live ? "Published (scheduled)" : "Scheduled") : "Draft");
</script>

<template>
    <Head title="Landing pages" />
    <AdminLayout title="Landing pages">
        <div class="page-heading">
            <div>
                <span class="eyebrow">MARKETING</span>
                <h1>Landing pages</h1>
                <p>Design product and campaign pages with drag & drop, then publish them on their own URL.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <Link href="/admin/landing-templates" class="btn secondary"><LayoutTemplate :size="18" />Templates</Link>
                <Link href="/admin/landing-pages/create" class="btn primary"><Plus :size="18" />Create landing page</Link>
            </div>
        </div>

        <section class="panel">
            <div class="lpl-tabs">
                <button :class="{ active: !status }" @click="setStatus('')">All <b>{{ total }}</b></button>
                <button :class="{ active: status === 'published' }" @click="setStatus('published')">Published <b>{{ counts.published || 0 }}</b></button>
                <button :class="{ active: status === 'draft' }" @click="setStatus('draft')">Drafts <b>{{ counts.draft || 0 }}</b></button>
                <button :class="{ active: status === 'scheduled' }" @click="setStatus('scheduled')">Scheduled <b>{{ counts.scheduled || 0 }}</b></button>
            </div>
            <form class="admin-filter-bar" @submit.prevent="apply()">
                <label class="admin-search"><Search :size="17" /><input v-model="search" type="search" placeholder="Search by name or URL" /></label>
                <select v-model="sort" aria-label="Sort" @change="direction = ''; apply()">
                    <option value="updated">Last updated</option>
                    <option value="created">Date created</option>
                    <option value="title">Name</option>
                    <option value="status">Status</option>
                </select>
                <button class="btn primary" type="submit">Search</button>
                <button v-if="search || status" class="btn secondary" type="button" @click="search = ''; status = ''; apply()">Clear</button>
                <button v-if="selected.length" class="btn secondary" type="button" style="color:#b42318" @click="bulkDelete"><Trash2 :size="16" />Delete {{ selected.length }}</button>
            </form>

            <div v-if="!records.data.length" class="lpl-empty">
                <PanelsTopLeft :size="40" />
                <h3>{{ total ? "No pages match your filters" : "Create your first landing page" }}</h3>
                <p>{{ total ? "Try a different search or status." : "Start from a ready-made template or a blank canvas." }}</p>
                <Link v-if="!total" href="/admin/landing-pages/create" class="btn primary"><Plus :size="18" />Create landing page</Link>
            </div>

            <div v-else class="table-scroll">
                <table class="lpl-table">
                    <thead>
                        <tr>
                            <th style="width:36px"><input v-model="allSelected" type="checkbox" aria-label="Select all" /></th>
                            <th><button class="lpl-sort" @click="sortBy('title')">PAGE</button></th>
                            <th><button class="lpl-sort" @click="sortBy('status')">STATUS</button></th>
                            <th>PRODUCT</th>
                            <th>ORDERS</th>
                            <th><button class="lpl-sort" @click="sortBy('updated')">UPDATED</button></th>
                            <th style="text-align:right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="page in records.data" :key="page.id">
                            <td><input v-model="selected" type="checkbox" :value="page.id" :aria-label="`Select ${page.title}`" /></td>
                            <td>
                                <Link :href="`/admin/landing-pages/${page.id}/edit`" class="lpl-title">{{ page.title }}</Link>
                                <a v-if="page.live" :href="page.url" target="_blank" class="lpl-url">/pages/{{ page.slug }} <ExternalLink :size="12" /></a>
                                <span v-else class="lpl-url">/pages/{{ page.slug }}</span>
                            </td>
                            <td>
                                <span :class="['lpl-status', page.live ? 'live' : page.status]">{{ statusLabel(page) }}</span>
                                <small v-if="page.status === 'scheduled' && !page.live" class="lpl-sub"><CalendarClock :size="12" /> {{ date(page.publish_at) }}</small>
                                <small v-if="page.has_unpublished_changes" class="lpl-sub">Unpublished changes</small>
                                <small v-if="page.has_password" class="lpl-sub"><Lock :size="12" /> Password</small>
                            </td>
                            <td>{{ page.product?.name || "—" }}</td>
                            <td><Link v-if="page.orders" :href="`/admin/orders`" class="lpl-orders">{{ page.orders }}</Link><span v-else>0</span></td>
                            <td>{{ date(page.updated_at) }}<small v-if="page.updated_by" class="lpl-sub">by {{ page.updated_by }}</small></td>
                            <td>
                                <div class="lpl-actions">
                                    <Link :href="`/admin/landing-pages/${page.id}/edit`" class="lpl-icon primary" title="Edit with builder"><Pencil :size="16" /></Link>
                                    <a :href="`/admin/landing-pages/${page.id}/preview`" target="_blank" class="lpl-icon" title="Preview draft"><Eye :size="16" /></a>
                                    <button v-if="!page.live" class="lpl-icon" title="Publish now" @click="post(page, 'publish')"><Rocket :size="16" /></button>
                                    <button v-else class="lpl-icon" title="Unpublish" @click="unpublish(page)"><EyeOff :size="16" /></button>
                                    <button class="lpl-icon" title="Duplicate" @click="post(page, 'duplicate')"><Copy :size="16" /></button>
                                    <button class="lpl-icon danger" title="Delete" @click="remove(page)"><Trash2 :size="16" /></button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="records.last_page > 1" class="table-footer">
                <span>{{ records.from || 0 }}–{{ records.to || 0 }} of {{ records.total }} pages</span>
                <div class="pagination">
                    <template v-for="(link, i) in records.links" :key="i">
                        <Link v-if="link.url" :href="link.url" :class="{ selected: link.active }" preserve-scroll>{{ i === 0 ? "Previous" : i === records.links.length - 1 ? "Next" : link.label }}</Link>
                        <span v-else>{{ i === 0 ? "Previous" : i === records.links.length - 1 ? "Next" : link.label }}</span>
                    </template>
                </div>
            </div>
        </section>
    </AdminLayout>
</template>

<style scoped>
.lpl-tabs { display: flex; flex-wrap: wrap; gap: 6px; padding: 16px 20px 0; }
.lpl-tabs button { display: inline-flex; align-items: center; gap: 8px; border: 1px solid #e5e7eb; border-radius: 999px; background: #fff; padding: 7px 14px; color: #475569; font-size: 13px; font-weight: 600; cursor: pointer; }
.lpl-tabs button b { border-radius: 99px; background: #f1f5f9; padding: 1px 8px; font-size: 11px; }
.lpl-tabs button.active { border-color: #16745b; background: #16745b; color: #fff; }
.lpl-tabs button.active b { background: rgba(255,255,255,.2); }
.lpl-table td { font-size: 13px; color: #475569; vertical-align: top; }
.lpl-table th { font-size: 10px; }
.lpl-sort { border: 0; background: none; padding: 0; font: inherit; color: inherit; letter-spacing: inherit; cursor: pointer; }
.lpl-title { display: block; color: #0f172a; font-weight: 700; font-size: 14px; text-decoration: none; }
.lpl-title:hover { color: #16745b; }
.lpl-url { display: inline-flex; align-items: center; gap: 4px; margin-top: 3px; color: #64748b; font-size: 12px; text-decoration: none; }
a.lpl-url:hover { color: #16745b; }
.lpl-status { display: inline-block; border-radius: 99px; padding: 3px 10px; font-size: 12px; font-weight: 700; background: #f1f5f9; color: #475569; }
.lpl-status.live { background: #dcfce7; color: #15803d; }
.lpl-status.scheduled { background: #e0e7ff; color: #4338ca; }
.lpl-sub { display: flex; align-items: center; gap: 4px; margin-top: 4px; color: #94a3b8; font-size: 11px; }
.lpl-orders { font-weight: 700; color: #16745b; }
.lpl-actions { display: flex; justify-content: flex-end; gap: 6px; }
.lpl-icon { display: grid; width: 34px; height: 34px; place-items: center; border: 1px solid #e5e7eb; border-radius: 9px; background: #fff; color: #475569; cursor: pointer; text-decoration: none; }
.lpl-icon:hover { border-color: #16745b; color: #16745b; }
.lpl-icon.primary { background: #16745b; border-color: #16745b; color: #fff; }
.lpl-icon.danger:hover { border-color: #b42318; color: #b42318; }
.lpl-empty { display: grid; justify-items: center; gap: 8px; padding: 60px 20px; text-align: center; color: #64748b; }
.lpl-empty h3 { margin: 8px 0 0; color: #0f172a; }
.lpl-empty p { margin: 0 0 8px; }
</style>
