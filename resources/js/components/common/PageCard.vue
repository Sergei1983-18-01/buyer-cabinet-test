<template>
    <section class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900" :class="paddingClass">
        <slot />
    </section>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    padded: { type: Boolean, default: true },
});

const paddingClass = computed(() => (props.padded ? 'p-4 sm:p-5' : ''));
</script>
