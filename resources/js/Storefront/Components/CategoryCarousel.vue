<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import { ChevronLeft, ChevronRight, Package } from "@lucide/vue";

defineProps({ categories: { type: Array, required: true } });
const track = ref(null);
const canScroll = ref(false);
const hover = ref(false);
const focused = ref(false);
const touching = ref(false);
let timer;
let observer;
let direction = 1;
let drag;
let dragged = false;

function measure() {
    const el = track.value;
    canScroll.value = el.scrollWidth - el.clientWidth > 2;
}

function move(step) {
    const el = track.value;
    const cards = el.children;
    if (!canScroll.value || cards.length < 2) return;
    const distance = cards[1].getBoundingClientRect().left - cards[0].getBoundingClientRect().left;
    el.scrollBy({ left: step * distance, behavior: "smooth" });
}

function advance() {
    if (!canScroll.value || hover.value || focused.value || touching.value || drag || document.hidden
        || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const el = track.value;
    if (el.scrollLeft <= 2) direction = 1;
    if (el.scrollLeft >= el.scrollWidth - el.clientWidth - 2) direction = -1;
    move(direction);
}

function startDrag(event) {
    if (event.pointerType !== "mouse" || event.button !== 0 || !canScroll.value) return;
    dragged = false;
    drag = { id: event.pointerId, x: event.clientX, left: track.value.scrollLeft };
}

function trackDrag(event) {
    if (drag?.id !== event.pointerId) return;
    const movement = event.clientX - drag.x;
    if (!dragged && Math.abs(movement) < 6) return;
    if (!dragged) {
        dragged = true;
        track.value.setPointerCapture(event.pointerId);
    }
    track.value.scrollLeft = drag.left - movement;
}

function stopDrag() {
    drag = undefined;
}

function preventDragClick(event) {
    if (dragged && event.detail > 0) {
        event.preventDefault();
        event.stopPropagation();
    }
    dragged = false;
}

onMounted(() => {
    observer = new ResizeObserver(measure);
    observer.observe(track.value);
    measure();
    timer = window.setInterval(advance, 3000);
});

onBeforeUnmount(() => {
    observer?.disconnect();
    window.clearInterval(timer);
});
</script>

<template>
    <section class="category-carousel mx-auto max-w-7xl px-4 pt-5 sm:pt-8" aria-label="Shop by category"
        @mouseenter="hover = true" @mouseleave="hover = false; if (!dragged) stopDrag()"
        @focusin="focused = true" @focusout="focused = $event.currentTarget.contains($event.relatedTarget)">
        <div class="category-carousel-row">
            <button v-if="canScroll" type="button" class="category-carousel-arrow" aria-label="Previous categories" data-no-spinner @click="move(-1)">
                <ChevronLeft :size="18" />
            </button>
            <div ref="track" class="category-carousel-track" :class="{ 'is-scrollable': canScroll }"
                @pointerdown="startDrag" @pointermove="trackDrag" @pointerup="stopDrag" @pointercancel="stopDrag"
                @lostpointercapture="stopDrag" @dragstart.prevent @click.capture="preventDragClick"
                @touchstart.passive="touching = true" @touchend.passive="touching = false" @touchcancel.passive="touching = false">
                <Link v-for="category in categories" :key="category.id" :href="`/categories/${encodeURIComponent(category.slug || category.id)}`"
                    class="category-carousel-card">
                    <span class="category-carousel-image">
                        <img v-if="category.image" :src="category.image" alt="" loading="lazy" draggable="false" />
                        <Package v-else :size="30" aria-hidden="true" />
                    </span>
                    <span>{{ category.name }}</span>
                </Link>
            </div>
            <button v-if="canScroll" type="button" class="category-carousel-arrow" aria-label="Next categories" data-no-spinner @click="move(1)">
                <ChevronRight :size="18" />
            </button>
        </div>
    </section>
</template>
