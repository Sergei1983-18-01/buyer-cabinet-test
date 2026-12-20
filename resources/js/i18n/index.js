import { createI18n } from 'vue-i18n';
import en from './locales/en.json';
import ru from './locales/ru.json';

export const LOCALE_KEY = 'panel_locale';
export const DEFAULT_LOCALE = 'ru';
export const AVAILABLE_LOCALES = ['ru', 'en'];

export function normalizeLocale(locale) {
    const value = String(locale || '').slice(0, 2).toLowerCase();

    return AVAILABLE_LOCALES.includes(value) ? value : DEFAULT_LOCALE;
}

export function getStoredLocale() {
    return normalizeLocale(localStorage.getItem(LOCALE_KEY) || DEFAULT_LOCALE);
}

const i18n = createI18n({
    legacy: false,
    globalInjection: true,
    locale: getStoredLocale(),
    fallbackLocale: 'en',
    messages: {
        en,
        ru,
    },
});

export default i18n;
