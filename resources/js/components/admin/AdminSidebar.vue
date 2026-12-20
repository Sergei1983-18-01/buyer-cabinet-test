<template>
    <aside :class="sidebarRootClass">
        <div class="flex h-full min-h-0 flex-col">
            <div class="flex h-16 shrink-0 items-center gap-3 overflow-hidden border-b px-3" :class="borderClass">
                <img
                    v-if="settingsStore.logoUrl"
                    :src="settingsStore.logoUrl"
                    alt=""
                    class="h-8 w-8 shrink-0 rounded-lg object-contain"
                />
                <div
                    v-else
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-sm font-semibold text-white"
                >
                    {{ appInitial }}
                </div>

                <div v-if="!isCollapsed" class="min-w-0 flex-1 truncate text-lg font-semibold">
                    {{ settingsStore.appName }}
                </div>
            </div>

            <nav
                class="admin-sidebar-nav min-h-0 flex-1 space-y-1 overflow-y-auto px-3 py-4"
                :class="sidebarNavClass"
            >
                <div v-for="item in visibleItems" :key="item.to" class="w-full">
                    <el-tooltip v-if="isCollapsed" :content="item.label" placement="right">
                        <router-link
                            class="flex h-10 w-full min-w-0 items-center justify-center rounded-xl px-0 text-sm transition-colors"
                            :class="isActive(item.to) ? activeClass : inactiveClass"
                            :to="item.to"
                            @click="handleNavigate"
                        >
                            <el-icon class="h-4 w-4 shrink-0"><component :is="item.icon" /></el-icon>
                        </router-link>
                    </el-tooltip>

                    <router-link
                        v-else
                        class="flex h-10 w-full min-w-0 items-center justify-start gap-3 rounded-xl px-3 text-sm transition-colors"
                        :class="isActive(item.to) ? activeClass : inactiveClass"
                        :to="item.to"
                        @click="handleNavigate"
                    >
                        <el-icon class="h-4 w-4 shrink-0"><component :is="item.icon" /></el-icon>
                        <span class="min-w-0 flex-1 truncate">{{ item.label }}</span>
                    </router-link>
                </div>
            </nav>

            <div class="shrink-0 space-y-1 border-t px-3 py-3" :class="borderClass">
                <button
                    v-if="mobile"
                    class="flex h-10 w-full min-w-0 items-center justify-start gap-3 rounded-xl px-3 text-sm transition-colors"
                    :class="inactiveClass"
                    type="button"
                    @click="layoutStore.closeMobileSidebar()"
                >
                    <el-icon class="h-4 w-4 shrink-0"><Fold /></el-icon>
                    <span class="min-w-0 flex-1 truncate">{{ t('layout.closeSidebar') }}</span>
                </button>

                <template v-else>
                    <el-tooltip :content="isCollapsed ? t('layout.expandSidebar') : t('layout.collapseSidebar')" placement="right">
                        <button
                            class="flex h-10 w-full min-w-0 items-center rounded-xl text-sm transition-colors"
                            :class="[inactiveClass, isCollapsed ? 'justify-center px-0' : 'justify-start gap-3 px-3']"
                            type="button"
                            @click="layoutStore.toggleSidebar()"
                        >
                            <el-icon class="h-4 w-4 shrink-0">
                                <Expand v-if="isCollapsed" />
                                <Fold v-else />
                            </el-icon>
                            <span v-if="!isCollapsed" class="min-w-0 flex-1 truncate">{{ t('layout.collapseSidebar') }}</span>
                        </button>
                    </el-tooltip>
                </template>

                <el-tooltip :content="sidebarThemeTooltip" placement="right">
                    <button
                        class="flex h-10 w-full min-w-0 items-center rounded-xl text-sm transition-colors"
                        :class="[inactiveClass, isCollapsed ? 'justify-center px-0' : 'justify-start gap-3 px-3']"
                        type="button"
                        @click="themeStore.toggleSidebarTheme()"
                    >
                        <el-icon class="h-4 w-4 shrink-0">
                            <Setting v-if="themeStore.sidebarTheme === 'auto'" />
                            <Moon v-else-if="themeStore.sidebarTheme === 'dark'" />
                            <Sunny v-else />
                        </el-icon>
                        <span v-if="!isCollapsed" class="min-w-0 flex-1 truncate">{{ sidebarThemeTooltip }}</span>
                    </button>
                </el-tooltip>
            </div>
        </div>
    </aside>
</template>

<script setup>
import { computed } from 'vue';
import { DataBoard, Document, Tickets, Expand, Fold, Key, Message, Moon, Setting, Sunny, User } from '@element-plus/icons-vue';
import { useI18n } from 'vue-i18n';
import { useRoute } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import { useLayoutStore } from '../../stores/layout';
import { useSettingsStore } from '../../stores/settings';
import { useThemeStore } from '../../stores/theme';

const props = defineProps({
    mobile: { type: Boolean, default: false },
});

const route = useRoute();
const authStore = useAuthStore();
const layoutStore = useLayoutStore();
const settingsStore = useSettingsStore();
const themeStore = useThemeStore();
const { t } = useI18n();

const appInitial = computed(() => settingsStore.appName.charAt(0).toUpperCase());
const sidebarDark = computed(() => themeStore.isSidebarDark);
const isCollapsed = computed(() => !props.mobile && layoutStore.sidebarCollapsed);

const sidebarRootClass = computed(() => [
    'h-screen shrink-0 overflow-hidden border-r transition-[width] duration-200',
    props.mobile ? 'w-64' : (isCollapsed.value ? 'w-[76px]' : 'w-64'),
    sidebarDark.value
        ? 'border-slate-800 bg-slate-950 text-slate-100'
        : 'border-slate-200 bg-white text-slate-900',
]);
const borderClass = computed(() => (sidebarDark.value ? 'border-slate-800' : 'border-slate-200'));
const activeClass = computed(() => (sidebarDark.value
    ? 'bg-blue-500/15 text-blue-300 ring-1 ring-inset ring-blue-500/20'
    : 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-100'));
const inactiveClass = computed(() => (sidebarDark.value
    ? 'text-slate-400 hover:bg-white/10 hover:text-slate-100'
    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950'));
const sidebarNavClass = computed(() => (sidebarDark.value ? 'admin-sidebar-nav--dark' : 'admin-sidebar-nav--light'));
const sidebarThemeTooltip = computed(() => {
    if (themeStore.sidebarTheme === 'dark') {
        return t('theme.sidebarDark');
    }

    if (themeStore.sidebarTheme === 'light') {
        return t('theme.sidebarLight');
    }

    return t('theme.sidebarAuto');
});
const menuItems = computed(() => [
    { to: '/admin/dashboard', label: t('common.dashboard'), icon: DataBoard, visible: true },
    { to: '/admin/orders/853933', label: t('common.order'), icon: Tickets, visible: authStore.hasPermission('orders.view') },
    { to: '/admin/users', label: t('common.users'), icon: User, visible: authStore.hasPermission('users.view') },
    { to: '/admin/roles', label: t('roles.title'), icon: Key, visible: authStore.hasPermission('roles.view') },
    { to: '/admin/settings', label: t('common.settings'), icon: Setting, visible: authStore.hasPermission('settings.view') },
    { to: '/admin/telegram', label: t('telegram.title'), icon: Message, visible: authStore.hasPermission('telegram.view') },
    { to: '/admin/audit-logs', label: t('auditLogs.title'), icon: Document, visible: authStore.hasPermission('audit_logs.view') },
]);
const visibleItems = computed(() => menuItems.value.filter((item) => item.visible));

function isActive(path) {
    return route.path === path || route.path.startsWith(`${path}/`);
}

function handleNavigate() {
    if (props.mobile) {
        layoutStore.closeMobileSidebar();
    }
}
</script>

<style scoped>
.admin-sidebar-nav {
    scrollbar-width: thin;
    scrollbar-gutter: stable;
}

.admin-sidebar-nav--light {
    scrollbar-color: rgb(203 213 225 / 0.9) transparent;
}

.admin-sidebar-nav--dark {
    scrollbar-color: rgb(71 85 105 / 0.9) transparent;
}

.admin-sidebar-nav::-webkit-scrollbar {
    width: 6px;
}

.admin-sidebar-nav::-webkit-scrollbar-track {
    background: transparent;
}

.admin-sidebar-nav::-webkit-scrollbar-thumb {
    border-radius: 999px;
    border: 2px solid transparent;
    background-clip: content-box;
}

.admin-sidebar-nav--light::-webkit-scrollbar-thumb {
    background-color: rgb(203 213 225 / 0.9);
}

.admin-sidebar-nav--light::-webkit-scrollbar-thumb:hover {
    background-color: rgb(148 163 184 / 0.95);
}

.admin-sidebar-nav--dark::-webkit-scrollbar-thumb {
    background-color: rgb(71 85 105 / 0.9);
}

.admin-sidebar-nav--dark::-webkit-scrollbar-thumb:hover {
    background-color: rgb(100 116 139 / 0.95);
}
</style>
