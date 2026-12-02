<script setup>
import HomeProductCard from "./HomeProductCard.vue";
import SectionHeading from "./SectionHeading.vue";
import { ref, onMounted, onBeforeUnmount } from "vue";
const props = defineProps({
    title: String,
    products: Array,
    href: { type: String, default: "/#collections" },
    autoplay: { type: Boolean, default: false },
    embedded: { type: Boolean, default: false },
    arrows: { type: Boolean, default: true },
    // Mobile only: show products as a 2-column grid limited to `mobileLimit`,
    // and "See all" expands the grid instead of leaving the page.
    gridOnMobile: { type: Boolean, default: false },
    mobileLimit: { type: Number, default: 6 },
});
const expanded = ref(false);
const track = ref(null);
let timer, frame, motionPreference;
let autoDirection = 1;
function animateTo(el, target) {
    cancelAnimationFrame(frame);
    const start = el.scrollLeft;
    const started = performance.now();
    el.style.scrollSnapType = 'none';
    el.style.scrollBehavior = 'auto';
    function tick(now) {
        const progress = Math.min((now - started) / 1200, 1);
        const eased = (1 - Math.cos(Math.PI * progress)) / 2;
        el.scrollLeft = start + (target - start) * eased;
        if (progress < 1) frame = requestAnimationFrame(tick);
        else { el.style.scrollSnapType = ''; el.style.scrollBehavior = ''; }
    }
    frame = requestAnimationFrame(tick);
}
function stopAnimation() {
    cancelAnimationFrame(frame);
    if (track.value) { track.value.style.scrollSnapType = ''; track.value.style.scrollBehavior = ''; }
}
function move(direction) {
    const el = track.value;
    if (!el) return;
    const max = el.scrollWidth - el.clientWidth;
    const step = el.querySelector(".prod-item")?.clientWidth || el.clientWidth;
    const left =
            direction > 0
                ? el.scrollLeft >= max - 5
                    ? 0
                    : el.scrollLeft + step
                : el.scrollLeft <= 5
                  ? max
                  : el.scrollLeft - step;
    if (props.autoplay && !motionPreference?.matches) animateTo(el, Math.max(0, Math.min(max,left)));
    else el.scrollTo({left, behavior: motionPreference?.matches ? 'instant' : 'smooth'});
}
onMounted(() => {
    motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (!props.autoplay) return;
    timer = setInterval(() => {
        const el = track.value;
        if (!el || document.hidden) return;
        const max = el.scrollWidth - el.clientWidth;
        if (max <= 5) return;
        if (el.scrollLeft >= max - 5) autoDirection = -1;
        else if (el.scrollLeft <= 5) autoDirection = 1;
        move(autoDirection);
    }, 5000);
});
onBeforeUnmount(() => { clearInterval(timer); stopAnimation(); });
</script>
<template>
    <section :class="embedded ? 'bg-white' : 'bg-white pt-8 sm:pt-12'">
        <div :class="embedded ? '' : 'mx-auto max-w-7xl px-4'">
            <SectionHeading v-if="!embedded" :title="title" :href="href" link-label="View all products" hide-icon />
            <div class="relative">
                <button
                    v-if="arrows"
                    data-no-spinner
                    @click="move(-1)"
                    aria-label="Previous products"
                    :class="{ 'max-md:hidden': gridOnMobile }"
                    class="absolute left-1 top-[36%] z-20 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-black shadow-md backdrop-blur transition hover:bg-black hover:text-white sm:left-3 sm:h-11 sm:w-11"
                >
                    <svg
                        class="h-4 w-4 sm:h-5 sm:w-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M15 19l-7-7 7-7"
                        />
                    </svg>
                </button>

                <div
                    ref="track"
                    @pointerdown="stopAnimation"
                    @wheel.passive="stopAnimation"
                    class="product-track -mx-2 flex snap-x snap-mandatory overflow-x-auto"
                    :class="{ 'max-md:grid max-md:grid-cols-2 max-md:gap-y-6 max-md:overflow-visible': gridOnMobile }"
                >
                    <div
                        v-for="(product, index) in products"
                        :key="product.id"
                        :class="{ 'max-md:hidden': gridOnMobile && !expanded && index >= mobileLimit }"
                        class="prod-item min-w-0 shrink-0 grow-0 basis-1/2 snap-start px-2 md:basis-1/3 lg:basis-1/4"
                    >
                        <HomeProductCard :product="product" class="h-full" />
                    </div>
                </div>
                <button
                    v-if="arrows"
                    data-no-spinner
                    @click="move(1)"
                    aria-label="Next products"
                    :class="{ 'max-md:hidden': gridOnMobile }"
                    class="absolute right-1 top-[36%] z-20 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-black shadow-md backdrop-blur transition hover:bg-black hover:text-white sm:right-3 sm:h-11 sm:w-11"
                >
                    <svg
                        class="h-4 w-4 sm:h-5 sm:w-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M9 5l7 7-7 7"
                        />
                    </svg>
                </button>
            </div>
            <button
                v-if="gridOnMobile && products.length > mobileLimit"
                type="button"
                class="mt-6 flex h-11 w-full items-center justify-center gap-2 border border-black text-xs font-semibold uppercase tracking-[0.16em] text-black md:hidden"
                :aria-expanded="expanded"
                @click="expanded = !expanded"
            >
                {{ expanded ? "Show less" : `See all (${products.length})` }}
            </button>
        </div>
    </section>
</template>
