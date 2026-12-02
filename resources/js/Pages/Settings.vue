<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import { Save, Building2, Image, Megaphone, Globe, MapPin } from "@lucide/vue";
import AdminLayout from "../Components/AdminLayout.vue";
import Field from "../Components/Field.vue";
import MediaPicker from "../Components/MediaPicker.vue";
const props = defineProps({ settings: Object, metaCapi: { type: Object, default: () => ({}) } });
const fields = [
    ["company_name", "Company name", "text"],
    ["header_location", "Header location", "text"],
    ["phone_one", "Phone one", "tel"],
    ["phone_two", "Phone two", "tel"],
    ["whatsapp", "WhatsApp number", "tel"],
    ["email_one", "Email one", "email"],
    ["email_two", "Email two", "email"],
    ["copyright", "Copyright", "text"],
];
const socials = [
    ["website", "Website (shown on invoice)"],
    ["facebook", "Facebook"],
    ["messenger", "Messenger link (m.me/yourpage)"],
    ["instagram", "Instagram"],
    ["youtube", "YouTube"],
    ["tiktok", "TikTok"],
];
const logos = [
    ["header_logo", "Header logo"],
    ["footer_logo", "Footer logo"],
    ["favicon", "Favicon"],
];
const initial = Object.fromEntries(
    [
        ...fields.map((f) => f[0]),
        "maps",
        "meta_pixel_id",
        "gtm_container_id",
        "address",
        "marquee",
        "invoice_note",
        "invoice_terms",
        ...socials.map((f) => f[0]),
    ].map((k) => [k, props.settings[k] || ""]),
);
logos.forEach(([key]) => {
    initial[key] = null;
    initial[key + "_path"] = "";
    initial["remove_" + key] = false;
});
initial.meta_pixel_enabled = Boolean(props.settings.meta_pixel_enabled);
initial.vendor_management_enabled = Boolean(props.settings.vendor_management_enabled);
initial.gtm_enabled = Boolean(props.settings.gtm_enabled);
// Server-side tracking (Meta Conversions API). The saved token is never sent back to the page.
initial.meta_capi_enabled = Boolean(props.metaCapi?.enabled);
initial.meta_capi_token = "";
initial.meta_capi_test_code = props.metaCapi?.test_event_code || "";
initial.remove_meta_capi_token = false;
const form = useForm(initial);
function save() {
    form.post("/admin/settings", {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.meta_capi_token = "";
            form.remove_meta_capi_token = false;
            logos.forEach(([key]) => {
                form[key] = null;
                form[key + "_path"] = "";
                form["remove_" + key] = false;
            });
        },
    });
}
</script>
<template>
    <Head title="Company settings" /><AdminLayout title="Settings"
        ><div class="page-heading">
            <div>
                <span class="eyebrow">MAKE IT YOURS</span>
                <h1>Company settings</h1>
                <p>
                    Your brand and contact details, connected to the storefront.
                </p>
            </div>
            <a href="/" target="_blank" class="btn" rel="noopener"
                >View storefront ↗</a
            >
        </div>
        <form @submit.prevent="save" class="settings-form">
            <section class="panel form-panel">
                <div class="form-panel-title">
                    <Building2 />
                    <div><h3>Vendor management</h3><p>Show vendor tools in the admin sidebar and product form.</p></div>
                </div>
                <label class="flex items-center gap-2">
                    <input type="checkbox" v-model="form.vendor_management_enabled" />
                    Enable vendor management
                </label>
                <p v-if="form.errors.vendor_management_enabled" class="field-error">{{ form.errors.vendor_management_enabled }}</p>
            </section>
            <section class="panel form-panel">
                <div class="form-panel-title"><Globe /><div><h3>Analytics &amp; conversion tracking</h3><p>Connect your Meta Pixel and Google Tag Manager.</p></div></div>
                <div class="form-grid">
                    <Field id="meta_pixel_id" label="Meta Pixel ID" :error="form.errors.meta_pixel_id" hint="Enter the numeric Pixel ID from Meta Events Manager."><input id="meta_pixel_id" v-model="form.meta_pixel_id" inputmode="numeric" maxlength="25" placeholder="Pixel ID" /></Field>
                    <Field id="gtm_container_id" label="Google Tag Manager Container ID" :error="form.errors.gtm_container_id" hint="Your web container ID begins with GTM-."><input id="gtm_container_id" v-model="form.gtm_container_id" maxlength="24" placeholder="GTM-XXXXXXX" /></Field>
                </div>
                <div style="display:flex;gap:24px;flex-wrap:wrap;margin-top:18px"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" v-model="form.meta_pixel_enabled" /> Enable Meta Pixel</label><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" v-model="form.gtm_enabled" /> Enable Google Tag Manager</label></div>
                <div class="form-grid" style="margin-top:22px">
                    <Field id="meta_capi_token" label="Meta Conversions API access token (server-side)" :error="form.errors.meta_capi_token" :hint="metaCapi.token_saved ? 'A token is saved. Leave blank to keep it, or paste a new one to replace it.' : 'Events Manager → your Pixel → Settings → Conversions API → Generate access token.'"><input id="meta_capi_token" v-model="form.meta_capi_token" type="password" autocomplete="off" maxlength="1000" :placeholder="metaCapi.token_saved ? '•••••••• saved' : 'Paste access token'" /></Field>
                    <Field id="meta_capi_test_code" label="Test event code (optional)" :error="form.errors.meta_capi_test_code" hint="From Events Manager → Test events. Clear it after testing so live events count normally."><input id="meta_capi_test_code" v-model="form.meta_capi_test_code" maxlength="50" placeholder="TEST12345" /></Field>
                </div>
                <div style="display:flex;gap:24px;flex-wrap:wrap;margin-top:14px"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" v-model="form.meta_capi_enabled" /> Enable server-side tracking (Conversions API)</label><label v-if="metaCapi.token_saved" style="display:flex;gap:8px;align-items:center"><input type="checkbox" v-model="form.remove_meta_capi_token" /> Remove saved token</label></div>
                <p style="font-size:12px;color:#718078;margin-top:14px">Events use BDT and product IDs. Purchase tracks placed cash-on-delivery orders and verified online payments. Configure Google Analytics tags in your GTM container; keep Meta Pixel tags there disabled when using the direct Pixel above.</p>
            </section>
            <section class="panel form-panel">
                <div class="form-panel-title">
                    <Building2 />
                    <div>
                        <h3>Company details</h3>
                        <p>Keep your customers connected.</p>
                    </div>
                </div>
                <div class="form-grid">
                    <Field
                        v-for="[key, label, type] in fields"
                        :key="key"
                        :id="key"
                        :label="label"
                        :error="form.errors[key]"
                        ><input
                            :id="key"
                            v-model="form[key]"
                            :type="type"
                            :required="key === 'company_name'"
                            :maxlength="
                                key === 'copyright' ? 300 : 255
                            " /></Field
                    ><Field
                        id="address"
                        label="Address"
                        :error="form.errors.address"
                    >
                        <textarea
                            id="address"
                            v-model="form.address"
                            rows="3"
                            maxlength="1000"
                        ></textarea>
                    </Field>
                    <Field
                        id="invoice_note"
                        label="Invoice thank-you note"
                        :error="form.errors.invoice_note"
                    >
                        <input
                            id="invoice_note"
                            v-model="form.invoice_note"
                            maxlength="300"
                            placeholder="Thanks for your business."
                        />
                    </Field>
                    <Field
                        id="invoice_terms"
                        label="Invoice terms & conditions"
                        :error="form.errors.invoice_terms"
                    >
                        <textarea
                            id="invoice_terms"
                            v-model="form.invoice_terms"
                            rows="3"
                            maxlength="2000"
                            placeholder="Shown at the bottom of every order invoice."
                        ></textarea>
                    </Field>
                </div>
            </section>
            <section class="panel form-panel">
                <div class="form-panel-title">
                    <MapPin />
                    <div>
                        <h3>Google Maps link</h3>
                        <p>Add a shareable map URL for your store location.</p>
                    </div>
                </div>
                <Field
                    id="maps"
                    label="Google Maps URL"
                    :error="form.errors.maps"
                    hint="Paste a Google Maps link, not iframe embed code."
                >
                    <input
                        id="maps"
                        v-model="form.maps"
                        type="url"
                        maxlength="2048"
                        placeholder="https://maps.google.com/..."
                    />
                </Field>
            </section>
            <section class="panel form-panel">
                <div class="form-panel-title">
                    <Image />
                    <div>
                        <h3>Brand assets</h3>
                        <p>
                            Images are optimized to WebP. Upload new files from
                            Media; use a square image for the favicon.
                        </p>
                    </div>
                </div>
                <div class="logo-grid">
                    <div
                        v-for="[key, label] in logos"
                        :key="key"
                        class="logo-field"
                    >
                        <div class="logo-preview">
                            <img
                                v-if="
                                    !form['remove_' + key] &&
                                    (form[key + '_path'] || settings[key])
                                "
                                :src="form[key + '_path'] || settings[key]"
                                :alt="label"
                            /><span v-else>No image</span>
                        </div>
                        <Field
                            :id="key"
                            :label="label"
                            :error="
                                form.errors[key] || form.errors[key + '_path']
                            "
                            hint="Choose from the media library. Upload new files from Media."
                        >
                            <MediaPicker
                                :id="key"
                                v-model="form[key + '_path']"
                                file-input
                                :label="'Choose ' + label.toLowerCase()"
                                @update:model-value="
                                    form[key] = null;
                                    form['remove_' + key] = false;
                                "
                            />
                        </Field>
                        <label
                            v-if="settings[key] && !form[key + '_path']"
                            class="remove-logo"
                            ><input
                                v-model="form['remove_' + key]"
                                type="checkbox"
                            />
                            Remove current image</label
                        >
                    </div>
                </div>
            </section>
            <section class="panel form-panel">
                <div class="form-panel-title">
                    <Megaphone />
                    <div>
                        <h3>Header announcement</h3>
                        <p>
                            This message scrolls across the top of the storefront.
                        </p>
                    </div>
                </div>
                <Field
                    id="marquee"
                    label="Announcement text"
                    :error="form.errors.marquee"
                >
                    <textarea
                        id="marquee"
                        v-model="form.marquee"
                        rows="3"
                        maxlength="1000"
                    ></textarea>
                </Field>
            </section>
            <section class="panel form-panel">
                <div class="form-panel-title">
                    <Globe />
                    <div>
                        <h3>Social media</h3>
                        <p>Only links you fill in will appear in the footer.</p>
                    </div>
                </div>
                <div class="form-grid">
                    <Field
                        v-for="[key, label] in socials"
                        :key="key"
                        :id="key"
                        :label="label"
                        :error="form.errors[key]"
                        ><input
                            :id="key"
                            v-model="form[key]"
                            type="url"
                            maxlength="2048"
                            placeholder="https://"
                    /></Field>
                </div>
            </section>
            <div class="settings-save">
                <span v-if="form.progress"
                    >Uploading {{ form.progress.percentage }}%</span
                ><button class="btn primary" :disabled="form.processing">
                    <Save :size="18" />{{
                        form.processing ? "Saving…" : "Save settings"
                    }}
                </button>
            </div>
        </form></AdminLayout
    >
</template>
<style scoped>
.settings-form {
    max-width: 1100px;
    display: grid;
    gap: 24px;
}
.logo-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}
.logo-preview {
    height: 130px;
    border: 1px dashed #cddbd5;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f5f7f6;
    margin-bottom: 16px;
    color: #718079;
}
.logo-preview img {
    max-width: 90%;
    max-height: 105px;
    object-fit: contain;
}
.logo-field {
    min-width: 0;
}
.remove-logo {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
}
.remove-logo input {
    width: auto;
}
.settings-save {
    position: sticky;
    bottom: 16px;
    padding: 16px;
    border: 1px solid #e0e8e3;
    background: white;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 16px;
    box-shadow: 0 8px 30px #1233200a;
}
textarea {
    width: 100%;
    resize: vertical;
}
@media (max-width: 760px) {
    .logo-grid {
        grid-template-columns: 1fr;
    }
}
</style>
