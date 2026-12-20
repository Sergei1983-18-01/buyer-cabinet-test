<template>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-normal text-slate-950 dark:text-slate-100">{{ title }}</h1>
            <p v-if="description" class="mt-1 max-w-3xl text-sm leading-6 text-slate-500 dark:text-slate-400">{{ description }}</p>
        </div>

        <div v-if="$slots.actions" class="flex shrink-0 flex-wrap gap-2 sm:justify-end">
            <slot name="actions" />
        </div>
    </div>
</template>

<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
});
</script>
