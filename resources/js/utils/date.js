import { getStoredLocale } from '../i18n';

export function formatDateTime(value) {
    if (!value) {
        return '—';
    }

    const locale = getStoredLocale() === 'en' ? 'en-US' : 'ru-RU';

    return new Intl.DateTimeFormat(locale, {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
}
