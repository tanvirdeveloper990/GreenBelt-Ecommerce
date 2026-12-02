<script setup>
defineProps({ blocks: Array });
</script>

<template>
    <section class="mission-page mx-auto max-w-7xl px-4" aria-labelledby="mission-page-title">
        <header class="mission-intro">
            <h1 id="mission-page-title">Mission &amp; Vision</h1>
            <p>
                <span>We believe the things you carry should make everyday life easier.</span>
                <span>That belief shapes what we offer today and what we’re working toward next.</span>
            </p>
        </header>
        <article v-for="(block, index) in blocks" :key="block.id" class="mission-block">
            <div class="mission-media">
                <img :src="block.image" alt="" :loading="index === 0 ? 'eager' : 'lazy'" />
            </div>
            <div class="mission-copy">
                <h2>{{ block.title }}</h2>
                <div class="mission-description" v-html="block.description"></div>
            </div>
        </article>
    </section>
</template>

<style scoped>
.mission-page { padding-block: clamp(2rem, 6vw, 5rem); }
.mission-intro { margin: 0 auto clamp(1.8rem, 4vw, 3rem); max-width: 42rem; text-align: center; }
.mission-intro h1 { color: var(--store-forest); font-size: clamp(2rem, 4vw, 3.4rem); font-weight: 750; }
.mission-intro p { margin-top: .75rem; color: var(--store-muted); line-height: 1.7; }
.mission-intro p span { display: block; }
.mission-block { display: grid; overflow: hidden; border: 1px solid var(--store-line); border-radius: 1rem; background: var(--store-paper); }
.mission-block + .mission-block { margin-top: clamp(1.1rem, 3vw, 2.5rem); }
.mission-media { position: relative; aspect-ratio: 4 / 3; min-width: 0; background: var(--store-sage); }
.mission-media img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: fill; }
.mission-copy { align-self: center; min-width: 0; padding: clamp(1.3rem, 4.5vw, 4.5rem); overflow-wrap: anywhere; }
.mission-copy h2 { margin-bottom: .8rem; color: var(--store-forest); font-size: clamp(1.5rem, 3vw, 2.5rem); font-weight: 700; }
.mission-description { color: var(--store-muted); line-height: 1.8; }
.mission-description :deep(p + p) { margin-top: .8em; }
.mission-description :deep(ul) { list-style: disc; padding-inline-start: 1.4em; }
.mission-description :deep(ol) { list-style: decimal; padding-inline-start: 1.4em; }
.mission-description :deep(a) { color: var(--store-leaf); text-decoration: underline; }
@media (min-width: 768px) {
    .mission-block { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .mission-block:nth-of-type(even) .mission-media { grid-column: 2; grid-row: 1; }
    .mission-block:nth-of-type(even) .mission-copy { grid-column: 1; grid-row: 1; }
}
</style>
