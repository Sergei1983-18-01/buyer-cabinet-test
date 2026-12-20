import { defineStore } from 'pinia';
import i18n, { AVAILABLE_LOCALES, DEFAULT_LOCALE, LOCALE_KEY, normalizeLocale } from '../i18n';
import http from '../services/http';
import * as profileService from '../services/profileService';
import { useAuthStore } from './auth';

export const useLocaleStore = defineStore('locale', {
    state: () => ({
        locale: normalizeLocale(localStorage.getItem(LOCALE_KEY) || DEFAULT_LOCALE),
        availableLocales: AVAILABLE_LOCALES,
    }),

    getters: {
        currentLocale: (state) => state.locale,
        isRu: (state) => state.locale === 'ru',
        isEn: (state) => state.locale === 'en',
    },

    actions: {
        initLocale(defaultLocale = DEFAULT_LOCALE, userLocale = null) {
            const storedLocale = localStorage.getItem(LOCALE_KEY);
            const selectedLocale = userLocale || storedLocale || defaultLocale || DEFAULT_LOCALE;

            this.applyLocale(selectedLocale, Boolean(userLocale || storedLocale));
        },

        async setLocale(locale, options = {}) {
            const syncUser = typeof options === 'boolean' ? options : (options.saveToServer ?? true);
            const persist = typeof options === 'boolean' ? true : (options.persist ?? true);
            const normalizedLocale = this.applyLocale(locale, persist);
            const authStore = useAuthStore();

            if (syncUser && authStore.isAuthenticated) {
                await this.saveUserLocale(normalizedLocale);
            }
        },

        async saveUserLocale(locale) {
            const authStore = useAuthStore();
            const { data } = await profileService.updateLocale(locale);

            authStore.user = data.user;

            return data;
        },

        applyLocale(locale, persist = true) {
            const normalizedLocale = normalizeLocale(locale);

            this.locale = normalizedLocale;

            if (persist) {
                localStorage.setItem(LOCALE_KEY, normalizedLocale);
            }

            i18n.global.locale.value = normalizedLocale;
            http.defaults.headers.common['X-Locale'] = normalizedLocale;

            return normalizedLocale;
        },
    },
});
