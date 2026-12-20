import { defineStore } from 'pinia';
import * as authService from '../services/authService';
import { TOKEN_KEY } from '../services/http';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
        token: localStorage.getItem(TOKEN_KEY),
        initialized: false,
        loading: false,
    }),

    getters: {
        isAuthenticated: (state) => Boolean(state.token && state.user),
        userName: (state) => state.user?.name || state.user?.email || 'User',
        userRoles: (state) => state.user?.roles?.map((role) => (typeof role === 'string' ? role : role.name)) || [],
        userPermissions: (state) => state.user?.permissions || [],
        isAdmin() {
            return this.userRoles.includes('admin');
        },
        hasPermission() {
            return (permission) => this.isAdmin || this.userPermissions.includes(permission);
        },
        hasAnyPermission() {
            return (permissions) => this.isAdmin || permissions.some((permission) => this.userPermissions.includes(permission));
        },
    },

    actions: {
        async login(credentials) {
            this.loading = true;

            try {
                const { data } = await authService.login(credentials);

                this.setToken(data.token);
                this.user = data.user;
                this.initialized = true;
                await this.applyUserLocale(data.user);

                return data;
            } finally {
                this.loading = false;
            }
        },

        async register(payload) {
            this.loading = true;

            try {
                const { data } = await authService.register(payload);

                this.setToken(data.token);
                this.user = data.user;
                this.initialized = true;
                await this.applyUserLocale(data.user);

                return data;
            } finally {
                this.loading = false;
            }
        },

        async fetchMe() {
            if (!this.token) {
                this.clearAuth();
                return null;
            }

            this.loading = true;

            try {
                const { data } = await authService.me();

                this.user = data.user;
                this.initialized = true;
                await this.applyUserLocale(data.user);

                return data.user;
            } catch (error) {
                this.clearAuth();
                throw error;
            } finally {
                this.loading = false;
            }
        },

        async logout() {
            this.loading = true;

            try {
                if (this.token) {
                    await authService.logout();
                }
            } finally {
                this.clearAuth();
                this.loading = false;
            }
        },

        setToken(token) {
            this.token = token;
            localStorage.setItem(TOKEN_KEY, token);
        },

        setUser(user) {
            this.user = user;
        },

        clearAuth() {
            this.user = null;
            this.token = null;
            this.initialized = true;
            localStorage.removeItem(TOKEN_KEY);
        },

        async applyUserLocale(user) {
            if (user?.locale) {
                const { useLocaleStore } = await import('./locale');
                const localeStore = useLocaleStore();

                await localeStore.setLocale(user.locale, { saveToServer: false });
            }
        },
    },
});
