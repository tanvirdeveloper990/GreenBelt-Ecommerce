<script setup>
// Newsletter / contact / lead form → saved as a landing page submission.
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import { useLanding } from "../context";

const props = defineProps({ node: { type: Object, required: true } });
const lp = useLanding();
const p = computed(() => props.node.props || {});
const editing = computed(() => lp.mode === "edit");
const form = ref({ name: "", email: "", phone: "", message: "", website: "" });
const errors = ref({});
const sending = ref(false);
const done = ref(false);

function submit() {
    if (editing.value || sending.value) return;
    if (!lp.page?.slug || !lp.page?.id) {
        errors.value = { phone: "Forms work on the published page." };
        return;
    }
    sending.value = true;
    errors.value = {};
    router.post(`/pages/${lp.page.slug}/forms`, { form_type: p.value.formType || "lead", ...form.value }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            done.value = true;
            form.value = { name: "", email: "", phone: "", message: "", website: "" };
        },
        onError: (bag) => { errors.value = bag; },
        onFinish: () => { sending.value = false; },
    });
}
</script>

<template>
    <form :class="['lp-form', p.layout === 'inline' && 'is-inline']" novalidate @submit.prevent="submit">
        <h3 v-if="p.title" class="lp-form-title">{{ p.title }}</h3>
        <div v-if="done" class="lp-success" role="status">{{ p.formType === "newsletter" ? "ধন্যবাদ! সাবস্ক্রাইব সম্পন্ন হয়েছে।" : "ধন্যবাদ! আমরা শীঘ্রই যোগাযোগ করবো।" }}</div>
        <template v-else>
            <label v-if="p.showName" class="lp-field-row"><span>{{ p.nameLabel }}</span><input v-model="form.name" class="lp-input" autocomplete="name" maxlength="160" /></label>
            <label v-if="p.showEmail || p.formType === 'newsletter'" class="lp-field-row"><span>{{ p.emailLabel }}</span><input v-model="form.email" class="lp-input" type="email" autocomplete="email" :required="p.formType === 'newsletter'" maxlength="255" /><small v-if="errors.email" class="lp-error">{{ errors.email }}</small></label>
            <label v-if="p.showPhone" class="lp-field-row"><span>{{ p.phoneLabel }}</span><input v-model="form.phone" class="lp-input" type="tel" autocomplete="tel" maxlength="40" /><small v-if="errors.phone" class="lp-error">{{ errors.phone }}</small></label>
            <label v-if="p.showMessage" class="lp-field-row"><span>{{ p.messageLabel }}</span><textarea v-model="form.message" class="lp-textarea" rows="4" maxlength="5000"></textarea></label>
            <input v-model="form.website" class="lp-hp" tabindex="-1" autocomplete="off" aria-hidden="true" />
            <button type="submit" class="lp-btn" :disabled="sending">{{ sending ? "..." : p.buttonText }}</button>
        </template>
    </form>
</template>
