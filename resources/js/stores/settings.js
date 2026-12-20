import { defineStore } from 'pinia';
import * as settingsService from '../services/settingsService';

export const useSettingsStore = defineStore('settings', {
    state: () => ({
        publicSettings: {},
        adminSettings: null,
        assetVersion: Date.now(),
        loaded: false,
        loading: false,
    }),

    getters: {
        appName: (state) => state.publicSettings?.app_name || 'Panel',
        appDescription: (state) => state.publicSettings?.app_description || '',
        logoUrl: (state) => versionedAssetUrl(state.publicSettings?.logo_url || '', state.assetVersion),
        faviconUrl: (state) => versionedAssetUrl(state.publicSettings?.favicon_url || '/favicon.ico', state.assetVersion),
        defaultLocale: (state) => state.publicSettings?.default_locale || 'ru',
        registrationEnabled: (state) => Boolean(state.publicSettings?.registration_enabled),
    },

    actions: {
        async fetchPublicSettings() {
            this.loading = true;

            try {
                const { data } = await settingsService.getPublicSettings();

                this.publicSettings = data.settings || {};
                this.assetVersion = Date.now();
                this.loaded = true;
                this.applyFavicon();

                return this.publicSettings;
            } finally {
                this.loading = false;
            }
        },

        async fetchAdminSettings() {
            this.loading = true;

            try {
                const { data } = await settingsService.getAdminSettings();

                this.adminSettings = data.settings || {};

                return this.adminSettings;
            } finally {
                this.loading = false;
            }
        },

        async updateAdminSettings(payload) {
            const { data } = await settingsService.updateAdminSettings(payload);

            this.adminSettings = data.settings || {};
            await this.fetchPublicSettings();

            return data;
        },

        async uploadLogo(file) {
            const { data } = await settingsService.uploadLogo(file);

            this.adminSettings = data.settings || {};
            await this.fetchPublicSettings();

            return data;
        },

        async deleteLogo() {
            const { data } = await settingsService.deleteLogo();

            this.adminSettings = data.settings || {};
            await this.fetchPublicSettings();

            return data;
        },

        async uploadFavicon(file) {
            const { data } = await settingsService.uploadFavicon(file);

            this.adminSettings = data.settings || {};
            await this.fetchPublicSettings();

            return data;
        },

        async deleteFavicon() {
            const { data } = await settingsService.deleteFavicon();

            this.adminSettings = data.settings || {};
            await this.fetchPublicSettings();

            return data;
        },

        applyFavicon() {
            if (typeof document === 'undefined') {
                return;
            }

            let link = document.querySelector('link[rel="icon"]');

            if (!link) {
                link = document.createElement('link');
                link.setAttribute('rel', 'icon');
                document.head.appendChild(link);
            }

            link.setAttribute('href', this.faviconUrl);
        },
    },
});

function versionedAssetUrl(url, version) {
    if (!url) {
        return '';
    }

    const separator = url.includes('?') ? '&' : '?';

    return `${url}${separator}v=${version}`;
}
