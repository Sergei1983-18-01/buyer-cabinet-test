import { defineStore } from 'pinia';

const THEME_KEY = 'panel_theme';
const SIDEBAR_THEME_KEY = 'panel_sidebar_theme';
const THEMES = ['light', 'dark'];
const SIDEBAR_THEMES = ['auto', 'light', 'dark'];

export const useThemeStore = defineStore('theme', {
    state: () => ({
        theme: 'light',
        sidebarTheme: 'auto',
    }),

    getters: {
        isDark: (state) => state.theme === 'dark',
        isSidebarDark: (state) => {
            if (state.sidebarTheme === 'dark') {
                return true;
            }

            if (state.sidebarTheme === 'light') {
                return false;
            }

            return state.theme === 'dark';
        },
    },

    actions: {
        initTheme() {
            const storedTheme = localStorage.getItem(THEME_KEY);
            const storedSidebarTheme = localStorage.getItem(SIDEBAR_THEME_KEY);

            this.theme = THEMES.includes(storedTheme) ? storedTheme : 'light';
            this.sidebarTheme = SIDEBAR_THEMES.includes(storedSidebarTheme) ? storedSidebarTheme : 'auto';
            this.applyTheme();
        },

        setTheme(theme) {
            this.theme = THEMES.includes(theme) ? theme : 'light';
            localStorage.setItem(THEME_KEY, this.theme);
            this.applyTheme();
        },

        toggleTheme() {
            this.setTheme(this.theme === 'dark' ? 'light' : 'dark');
        },

        setSidebarTheme(theme) {
            this.sidebarTheme = SIDEBAR_THEMES.includes(theme) ? theme : 'auto';
            localStorage.setItem(SIDEBAR_THEME_KEY, this.sidebarTheme);
        },

        toggleSidebarTheme() {
            const nextTheme = {
                auto: 'dark',
                dark: 'light',
                light: 'auto',
            };

            this.setSidebarTheme(nextTheme[this.sidebarTheme] || 'auto');
        },

        applyTheme() {
            document.documentElement.classList.toggle('dark', this.theme === 'dark');
        },
    },
});
