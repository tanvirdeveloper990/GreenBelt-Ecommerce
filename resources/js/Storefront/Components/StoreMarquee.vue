<script setup>
import { computed, ref, watch } from "vue";

const props = defineProps({ message: String });
const marquee = computed(() => props.message?.trim());
const marqueeWindow = ref(null);
const announcementCopies = ref(1);
const announcementDuration = ref(28);

watch([marqueeWindow, marquee], ([viewport], _, onCleanup) => {
    const message = viewport?.querySelector('.store-marquee-copy');
    if (!message) return;

    function measure() {
        const width = message.getBoundingClientRect().width;
        if (!width) return;
        announcementCopies.value = Math.max(1, Math.ceil(viewport.clientWidth / width));
        announcementDuration.value = width * announcementCopies.value / 60;
    }

    const observer = new ResizeObserver(measure);
    observer.observe(viewport);
    observer.observe(message);
    measure();
    onCleanup(() => observer.disconnect());
}, { flush: 'post' });
</script>

<template>
    <div v-if="marquee" class="store-marquee">
        <div ref="marqueeWindow" class="store-marquee-window">
            <div class="store-marquee-track" :style="{ animationDuration: `${announcementDuration}s` }">
                <div v-for="group in 2" :key="group" class="store-marquee-group" :aria-hidden="group === 2 ? 'true' : undefined">
                    <span v-for="copy in announcementCopies" :key="copy" class="store-marquee-copy"
                        :aria-hidden="copy > 1 ? 'true' : undefined">{{ marquee }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
