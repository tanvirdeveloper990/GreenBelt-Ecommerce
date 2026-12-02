<script setup>
// Crop an image in the browser and save the result as a NEW file in the media library.
// The original image (e.g. the product photo) is never modified.
import { computed, onMounted, ref, watch } from "vue";
import { Loader2, X } from "@lucide/vue";

const props = defineProps({ src: { type: String, required: true } });
const emit = defineEmits(["close", "done"]);
const ratios = [["1:1", 1], ["4:3", 4 / 3], ["3:4", 3 / 4], ["16:9", 16 / 9], ["4:5", 4 / 5]];
const ratio = ref(1);
const zoom = ref(1);
const posX = ref(50);
const posY = ref(50);
const canvas = ref(null);
const image = ref(null);
const error = ref("");
const saving = ref(false);

function load() {
    const img = new Image();
    img.crossOrigin = "anonymous";
    img.onload = () => { image.value = img; draw(); };
    img.onerror = () => { error.value = "This image could not be loaded for cropping."; };
    img.src = props.src;
}
// Region of the source image that the crop covers.
const region = computed(() => {
    const img = image.value;
    if (!img) return null;
    let w = img.naturalWidth;
    let h = w / ratio.value;
    if (h > img.naturalHeight) {
        h = img.naturalHeight;
        w = h * ratio.value;
    }
    w /= zoom.value;
    h /= zoom.value;
    const x = (img.naturalWidth - w) * (posX.value / 100);
    const y = (img.naturalHeight - h) * (posY.value / 100);
    return { x, y, w, h };
});
function draw() {
    const r = region.value;
    const el = canvas.value;
    if (!r || !el) return;
    el.width = 480;
    el.height = Math.round(480 / ratio.value);
    el.getContext("2d").drawImage(image.value, r.x, r.y, r.w, r.h, 0, 0, el.width, el.height);
}
watch([ratio, zoom, posX, posY], draw);
onMounted(load);

function xsrf() {
    const cookie = document.cookie.split("; ").find((item) => item.startsWith("XSRF-TOKEN="));
    return cookie ? decodeURIComponent(cookie.slice(11)) : "";
}
async function save() {
    const r = region.value;
    if (!r) return;
    saving.value = true;
    error.value = "";
    try {
        const out = document.createElement("canvas");
        const width = Math.min(1600, Math.round(r.w));
        out.width = width;
        out.height = Math.round(width / ratio.value);
        out.getContext("2d").drawImage(image.value, r.x, r.y, r.w, r.h, 0, 0, out.width, out.height);
        const blob = await new Promise((resolve, reject) => {
            try { out.toBlob((b) => (b ? resolve(b) : reject(new Error("empty"))), "image/jpeg", 0.88); } catch (e) { reject(e); }
        });
        const body = new FormData();
        body.append("file", new File([blob], `cropped-${Date.now()}.jpg`, { type: "image/jpeg" }));
        const response = await fetch("/admin/media", { method: "POST", body, credentials: "same-origin", headers: { Accept: "application/json", "X-XSRF-TOKEN": xsrf(), "X-Requested-With": "XMLHttpRequest" } });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.data?.url) throw new Error(data.message || "Upload failed.");
        emit("done", data.data.url);
    } catch (e) {
        error.value = e?.name === "SecurityError"
            ? "This image's website does not allow cropping in the browser. Download it, upload it to the media library, then crop."
            : e.message || "Could not crop this image.";
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="md-backdrop" style="z-index:140" @click.self="emit('close')">
        <section class="md md-narrow" role="dialog" aria-label="Crop image">
            <header class="md-head"><h2>Crop image</h2><button type="button" class="md-x" aria-label="Close" @click="emit('close')"><X :size="18" /></button></header>
            <div class="md-body">
                <canvas ref="canvas" style="width:100%;border-radius:10px;background:#f1f5f9"></canvas>
                <div class="ctl-seg"><button v-for="[name, value] in ratios" :key="name" type="button" :class="{ on: ratio === value }" @click="ratio = value">{{ name }}</button></div>
                <label class="ctl-row"><span class="ctl-label">Zoom</span><input v-model.number="zoom" type="range" min="1" max="3" step="0.05" /></label>
                <label class="ctl-row"><span class="ctl-label">Horizontal position</span><input v-model.number="posX" type="range" min="0" max="100" /></label>
                <label class="ctl-row"><span class="ctl-label">Vertical position</span><input v-model.number="posY" type="range" min="0" max="100" /></label>
                <p v-if="error" class="md-warn">{{ error }}</p>
            </div>
            <footer class="md-foot"><span class="ctl-help">Saved as a new image in the media library.</span><button type="button" class="ctl-btn" @click="emit('close')">Cancel</button><button type="button" class="ctl-btn primary" :disabled="saving || !image" @click="save"><Loader2 v-if="saving" :size="14" /> Save cropped copy</button></footer>
        </section>
    </div>
</template>
