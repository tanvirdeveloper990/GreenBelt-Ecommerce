<script setup>
import { Package } from "@lucide/vue";
import { Link } from "@inertiajs/vue3";

defineProps({ title: String, href: String, linkLabel: String, linkIcon: Object, icon: Object, hideIcon: Boolean });
</script>

<template>
    <div class="store-section-heading">
        <h2 class="store-section-title flex min-w-0 items-center gap-2">
            <component v-if="!hideIcon" :is="icon || Package" :size="22" class="shrink-0" aria-hidden="true" />
            <span>{{ title }}</span><span class="store-heading-streaks shrink-0" aria-hidden="true"></span>
        </h2>
        <Link v-if="href && linkLabel" :href="href" class="store-section-action">
            <component v-if="linkIcon" :is="linkIcon" :size="14" class="shrink-0" aria-hidden="true" />
            {{ linkLabel }}
        </Link>
    </div>
</template>
