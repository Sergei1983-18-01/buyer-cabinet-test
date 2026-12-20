import { defineStore } from 'pinia';

const SIDEBAR_COLLAPSED_KEY = 'panel_sidebar_collapsed';

export const useLayoutStore = defineStore('layout', {
    state: () => ({
        sidebarCollapsed: false,
        mobileSidebarOpen: false,
    }),

    actions: {
        initLayout() {
            this.sidebarCollapsed = localStorage.getItem(SIDEBAR_COLLAPSED_KEY) === 'true';
            this.mobileSidebarOpen = false;
        },

        setSidebarCollapsed(value) {
            this.sidebarCollapsed = Boolean(value);
            localStorage.setItem(SIDEBAR_COLLAPSED_KEY, String(this.sidebarCollapsed));
        },

        toggleSidebar() {
            this.setSidebarCollapsed(!this.sidebarCollapsed);
        },

        openMobileSidebar() {
            this.mobileSidebarOpen = true;
        },

        closeMobileSidebar() {
            this.mobileSidebarOpen = false;
        },

        toggleMobileSidebar() {
            this.mobileSidebarOpen = !this.mobileSidebarOpen;
        },
    },
});
