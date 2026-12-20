<template>
    <div
        class="inline-flex h-8 shrink-0 items-center gap-1 rounded-full border border-slate-200 bg-slate-100/80 p-0.5 text-slate-500 shadow-sm dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-300"
        :aria-label="t('common.language')"
    >
        <span class="flex h-7 w-7 items-center justify-center rounded-full" aria-hidden="true">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9" />
                <path d="M3.6 9h16.8M3.6 15h16.8M12 3c2.2 2.4 3.3 5.4 3.3 9s-1.1 6.6-3.3 9M12 3C9.8 5.4 8.7 8.4 8.7 12s1.1 6.6 3.3 9" />
            </svg>
        </span>

        <button
            v-for="option in languageOptions"
            :key="option.value"
            class="flex h-7 min-w-9 items-center justify-center rounded-full px-2 text-xs font-semibold leading-none transition"
            :class="option.value === localeStore.currentLocale
                ? 'bg-white text-slate-950 shadow-sm dark:bg-slate-100 dark:text-slate-950'
                : 'text-slate-500 hover:bg-white/60 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white'"
            type="button"
            @click="changeLocale(option.value)"
        >
            {{ option.label }}
        </button>
    </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n';
import { useLocaleStore } from '../../stores/locale';

const localeStore = useLocaleStore();
const { t } = useI18n();
const languageOptions = [
    { label: 'RU', value: 'ru' },
    { label: 'EN', value: 'en' },
];

async function changeLocale(locale) {
    if (locale === localeStore.currentLocale) {
        return;
    }

    await localeStore.setLocale(locale);
}
</script>
