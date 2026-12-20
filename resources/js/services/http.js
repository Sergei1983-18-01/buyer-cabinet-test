import axios from 'axios';
import i18n, { DEFAULT_LOCALE, LOCALE_KEY, normalizeLocale } from '../i18n';

const TOKEN_KEY = 'panel_admin_token';

const http = axios.create({
    baseURL: '/api/v1',
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
});

http.interceptors.request.use((config) => {
    const token = localStorage.getItem(TOKEN_KEY);
    const locale = normalizeLocale(localStorage.getItem(LOCALE_KEY) || i18n.global.locale.value || DEFAULT_LOCALE);

    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }

    config.headers['X-Locale'] = locale;

    if (config.data instanceof FormData) {
        delete config.headers['Content-Type'];
    }

    return config;
});

http.interceptors.response.use(
    (response) => response,
    async (error) => {
        if (error.response?.status === 401) {
            localStorage.removeItem(TOKEN_KEY);

            const { useAuthStore } = await import('../stores/auth');
            const authStore = useAuthStore();

            authStore.clearAuth();

            if (window.location.pathname !== '/login') {
                window.location.assign('/login');
            }
        }

        if (error.response?.status === 403 && window.location.pathname !== '/403') {
            window.location.assign('/403');
        }

        return Promise.reject(error);
    },
);

export { TOKEN_KEY };
export default http;
