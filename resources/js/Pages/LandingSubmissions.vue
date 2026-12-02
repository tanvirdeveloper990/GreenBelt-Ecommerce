<script setup>
import { ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import Swal from "sweetalert2";
import { Inbox, Search, Trash2 } from "@lucide/vue";
import AdminLayout from "../Components/AdminLayout.vue";

const props = defineProps({ records: Object, filters: Object });
const search = ref(props.filters?.search || "");
const type = ref(props.filters?.type || "");
const open = ref(null);
const apply = () => router.get("/admin/landing-submissions", { search: search.value || undefined, type: type.value || undefined }, { preserveState: true, replace: true });
async function remove(item) {
    const answer = await Swal.fire({ title: "Delete this submission?", icon: "warning", showCancelButton: true, confirmButtonText: "Delete", confirmButtonColor: "#b42318" });
    if (answer.isConfirmed) router.delete(`/admin/landing-submissions/${item.id}`, { preserveScroll: true });
}
const labels = { newsletter: "Newsletter", contact: "Contact", lead: "Lead" };
</script>

<template>
    <Head title="Landing page form submissions" />
    <AdminLayout title="Form submissions">
        <div class="page-heading">
            <div><span class="eyebrow">LANDING PAGES</span><h1>Form submissions</h1><p>Leads, contact messages and newsletter signups from your landing page forms.</p></div>
        </div>
        <section class="panel">
            <form class="admin-filter-bar" @submit.prevent="apply">
                <label class="admin-search"><Search :size="17" /><input v-model="search" type="search" placeholder="Search name, email or phone" /></label>
                <select v-model="type" aria-label="Form type"><option value="">All forms</option><option value="lead">Leads</option><option value="contact">Contact</option><option value="newsletter">Newsletter</option></select>
                <button class="btn primary">Apply</button>
            </form>
            <div v-if="!records.data.length" class="ls-empty"><Inbox :size="36" /><h3>No submissions yet</h3><p>Add a Form element to a landing page to start collecting leads.</p></div>
            <div v-else class="table-scroll">
                <table class="ls-table">
                    <thead><tr><th>DATE</th><th>FORM</th><th>NAME</th><th>CONTACT</th><th>PAGE</th><th></th></tr></thead>
                    <tbody>
                        <template v-for="item in records.data" :key="item.id">
                            <tr @click="open = open === item.id ? null : item.id" style="cursor:pointer">
                                <td>{{ new Date(item.created_at).toLocaleString() }}</td>
                                <td><span class="ls-type">{{ labels[item.form_type] || item.form_type }}</span></td>
                                <td>{{ item.name || "—" }}</td>
                                <td><a v-if="item.phone" :href="`tel:${item.phone}`" @click.stop>{{ item.phone }}</a><br v-if="item.phone && item.email" /><a v-if="item.email" :href="`mailto:${item.email}`" @click.stop>{{ item.email }}</a></td>
                                <td><Link v-if="item.landing_page" :href="`/admin/landing-pages/${item.landing_page.id}/edit`" @click.stop>{{ item.landing_page.title }}</Link><span v-else>—</span></td>
                                <td style="text-align:right"><button class="ls-del" title="Delete" @click.stop="remove(item)"><Trash2 :size="15" /></button></td>
                            </tr>
                            <tr v-if="open === item.id && (item.message || Object.keys(item.data || {}).length)"><td colspan="6" class="ls-msg"><p v-if="item.message">{{ item.message }}</p><p v-for="(value, key) in item.data || {}" :key="key"><strong>{{ key }}:</strong> {{ value }}</p></td></tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div v-if="records.last_page > 1" class="table-footer">
                <span>{{ records.from }}–{{ records.to }} of {{ records.total }}</span>
                <div class="pagination"><template v-for="(link, i) in records.links" :key="i"><Link v-if="link.url" :href="link.url" :class="{ selected: link.active }" preserve-scroll v-html="link.label" /><span v-else v-html="link.label"></span></template></div>
            </div>
        </section>
    </AdminLayout>
</template>

<style scoped>
.ls-table td { font-size: 13px; color: #475569; }
.ls-table th { font-size: 10px; }
.ls-type { border-radius: 99px; background: #eff6ff; padding: 3px 10px; color: #1d4ed8; font-size: 12px; font-weight: 700; }
.ls-del { display: grid; width: 32px; height: 32px; place-items: center; border: 1px solid #e5e7eb; border-radius: 8px; background: #fff; color: #b42318; cursor: pointer; }
.ls-msg { background: #f8fafc; }
.ls-msg p { margin: 0 0 4px; color: #334155; }
.ls-empty { display: grid; justify-items: center; gap: 6px; padding: 60px 20px; color: #64748b; text-align: center; }
.ls-empty h3 { margin: 6px 0 0; color: #0f172a; }
</style>
