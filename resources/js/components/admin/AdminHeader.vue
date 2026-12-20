<template>
    <header class="relative z-30 flex h-16 shrink-0 items-center justify-between border-b border-slate-200 bg-white px-4 dark:border-slate-800 dark:bg-slate-900 sm:px-6">
        <div class="flex min-w-0 items-center gap-2">
            <el-tooltip :content="t('layout.openSidebar')">
                <button
                    class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 lg:hidden"
                    :title="t('layout.openSidebar')"
                    type="button"
                    @click="openMobileSidebar"
                >
                    <el-icon><Menu /></el-icon>
                </button>
            </el-tooltip>

            <el-tooltip :content="layoutStore.sidebarCollapsed ? t('layout.expandSidebar') : t('layout.collapseSidebar')">
                <button
                    class="hidden h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 lg:inline-flex"
                    :title="layoutStore.sidebarCollapsed ? t('layout.expandSidebar') : t('layout.collapseSidebar')"
                    type="button"
                    @click="toggleDesktopSidebar"
                >
                    <el-icon>
                        <Expand v-if="layoutStore.sidebarCollapsed" />
                        <Fold v-else />
                    </el-icon>
                </button>
            </el-tooltip>

            <h1 class="truncate text-lg font-semibold text-slate-950 dark:text-slate-100">{{ title }}</h1>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <AdminLanguageSwitcher />
            <el-tooltip :content="themeStore.isDark ? t('theme.toggleToLight') : t('theme.toggleToDark')">
                <el-button circle @click="themeStore.toggleTheme()">
                    <el-icon>
                        <Sunny v-if="themeStore.isDark" />
                        <Moon v-else />
                    </el-icon>
                </el-button>
            </el-tooltip>
            <ProfileDropdown />
        </div>
    </header>
</template>

<script setup>
import { computed } from 'vue';
import { Expand, Fold, Menu, Moon, Sunny } from '@element-plus/icons-vue';
import { useI18n } from 'vue-i18n';
import { useRoute } from 'vue-router';
import { useLayoutStore } from '../../stores/layout';
import { useThemeStore } from '../../stores/theme';
import AdminLanguageSwitcher from './AdminLanguageSwitcher.vue';
import ProfileDropdown from './ProfileDropdown.vue';

const route = useRoute();
const layoutStore = useLayoutStore();
const themeStore = useThemeStore();
const { t } = useI18n();
const title = computed(() => (route.meta.titleKey ? t(route.meta.titleKey) : t('common.appName')));

function toggleDesktopSidebar() {
    layoutStore.toggleSidebar();
}

function openMobileSidebar() {
    layoutStore.openMobileSidebar();
}
</script>
