<template>
    <section class="space-y-6">
        <PageHeader :description="t('dashboard.description')" :title="t('dashboard.title')">
            <template #actions>
                <el-button :loading="loading" @click="fetchDashboard">
                    {{ t('common.refresh') }}
                </el-button>
            </template>
        </PageHeader>

        <el-alert
            v-if="errorMessage"
            :closable="false"
            :title="errorMessage"
            show-icon
            type="error"
        />

        <div v-loading="loading" class="space-y-6">
            <div v-if="statCards.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <article
                    v-for="card in statCards"
                    :key="card.key"
                    class="flex min-h-36 flex-col justify-between rounded-xl border border-slate-200 bg-gradient-to-br p-5 shadow-sm dark:border-slate-800"
                    :class="card.class"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-sm font-medium text-slate-600 dark:text-slate-300">{{ card.label }}</div>
                            <p class="mt-1 text-xs leading-5 text-slate-500 dark:text-slate-400">{{ card.description }}</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/80 text-slate-700 shadow-sm dark:bg-slate-900/70 dark:text-slate-200">
                            <el-icon size="20">
                                <component :is="card.icon" />
                            </el-icon>
                        </span>
                    </div>
                    <div class="mt-4 text-3xl font-semibold text-slate-950 dark:text-slate-50">{{ card.value }}</div>
                </article>
            </div>

            <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
                <div class="space-y-6">
                    <PageCard v-if="quickLinks.length">
                        <h2 class="text-lg font-semibold text-gray-900">{{ t('dashboard.quickActions') }}</h2>

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <router-link
                                v-for="link in quickLinks"
                                :key="link.key"
                                class="group flex items-center gap-4 rounded-xl border border-slate-200 p-4 transition hover:border-blue-200 hover:bg-blue-50 dark:border-slate-800 dark:hover:border-blue-900 dark:hover:bg-blue-950/30"
                                :to="link.route"
                            >
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-700 group-hover:bg-white dark:bg-slate-800 dark:text-slate-200 dark:group-hover:bg-slate-900">
                                    <el-icon>
                                        <component :is="quickLinkMeta(link.key).icon" />
                                    </el-icon>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-slate-900 dark:text-slate-100">{{ quickLinkMeta(link.key).label }}</span>
                                    <span class="mt-0.5 block text-xs leading-5 text-slate-500 dark:text-slate-400">{{ quickLinkMeta(link.key).description }}</span>
                                </span>
                                <span class="text-xs font-medium text-blue-600 dark:text-blue-300">{{ t('common.open') }}</span>
                            </router-link>
                        </div>
                    </PageCard>

                    <PageCard v-if="hasAuditAccess">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-lg font-semibold text-gray-900">{{ t('dashboard.recentActivity') }}</h2>
                            <router-link class="text-sm font-medium text-blue-600 hover:text-blue-700" to="/admin/audit-logs">
                                {{ t('common.open') }}
                            </router-link>
                        </div>

                        <div v-if="recentAuditLogs.length" class="mt-4 divide-y divide-gray-100">
                            <div v-for="log in recentAuditLogs" :key="log.id" class="py-3">
                                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                    <el-tag effect="plain" size="small">{{ log.action }}</el-tag>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ formatDateTime(log.created_at) }}</div>
                                </div>
                                <div class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                                    {{ log.description || '—' }}
                                </div>
                                <div v-if="log.user" class="mt-1 text-xs text-slate-400">
                                    {{ log.user.name }} · {{ log.user.email }}
                                </div>
                            </div>
                        </div>

                        <div v-else class="mt-4 rounded-md bg-gray-50 p-5 text-center text-sm text-gray-500">
                            {{ t('dashboard.emptyActivity') }}
                        </div>
                    </PageCard>
                </div>

                <PageCard>
                    <h2 class="text-lg font-semibold text-slate-950 dark:text-slate-100">{{ t('dashboard.currentUser') }}</h2>

                    <div class="mt-4 flex items-center gap-3">
                        <span class="h-12 w-12 overflow-hidden rounded-full bg-blue-600">
                            <img v-if="avatarUrl" class="h-full w-full object-cover" :src="avatarUrl" alt="" />
                            <span v-else class="flex h-full w-full items-center justify-center text-base font-semibold text-white">
                                {{ initials }}
                            </span>
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-semibold text-slate-950 dark:text-slate-100">{{ authStore.userName }}</div>
                            <div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ authStore.user?.email }}</div>
                        </div>
                    </div>

                    <dl class="mt-4 space-y-4">
                        <div>
                            <dt class="text-xs font-medium uppercase text-gray-500">{{ t('dashboard.roles') }}</dt>
                            <dd class="mt-2 flex flex-wrap gap-2">
                                <el-tag v-for="role in authStore.userRoles" :key="role" size="small">
                                    {{ role }}
                                </el-tag>
                            </dd>
                        </div>
                    </dl>

                    <router-link class="mt-5 inline-flex text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-300" to="/admin/profile">
                        {{ t('dashboard.profileLink') }}
                    </router-link>
                </PageCard>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { CircleCheck, Document, Key, Setting, User, Warning } from '@element-plus/icons-vue';
import { useI18n } from 'vue-i18n';
import PageCard from '../../components/common/PageCard.vue';
import PageHeader from '../../components/common/PageHeader.vue';
import { useAuthStore } from '../../stores/auth';
import * as dashboardService from '../../services/dashboardService';
import { formatDateTime } from '../../utils/date';

const authStore = useAuthStore();
const { t } = useI18n();

const loading = ref(false);
const errorMessage = ref('');
const stats = ref({});
const quickLinks = ref([]);
const recentAuditLogs = ref([]);

const statDefinitions = [
    ['users_total', 'dashboard.stats.usersTotal', 'dashboard.stats.usersTotalDescription', User, 'from-blue-50 to-indigo-50 dark:from-blue-950/40 dark:to-indigo-950/20'],
    ['users_active', 'dashboard.stats.usersActive', 'dashboard.stats.usersActiveDescription', CircleCheck, 'from-emerald-50 to-teal-50 dark:from-emerald-950/40 dark:to-teal-950/20'],
    ['users_inactive', 'dashboard.stats.usersInactive', 'dashboard.stats.usersInactiveDescription', Warning, 'from-amber-50 to-slate-50 dark:from-amber-950/30 dark:to-slate-900'],
    ['roles_total', 'dashboard.stats.rolesTotal', 'dashboard.stats.rolesDescription', Key, 'from-violet-50 to-fuchsia-50 dark:from-violet-950/40 dark:to-fuchsia-950/20'],
    ['audit_logs_today', 'dashboard.stats.auditLogsToday', 'dashboard.stats.auditLogsDescription', Document, 'from-cyan-50 to-blue-50 dark:from-cyan-950/40 dark:to-blue-950/20'],
];

const statCards = computed(() => statDefinitions
    .filter(([key]) => stats.value?.[key] !== null && stats.value?.[key] !== undefined)
    .map(([key, labelKey, descriptionKey, icon, cardClass]) => ({
        key,
        label: t(labelKey),
        description: t(descriptionKey),
        value: stats.value[key],
        icon,
        class: cardClass,
    })));

const hasAuditAccess = computed(() => authStore.hasPermission('audit_logs.view'));

const initials = computed(() => authStore.userName.slice(0, 1).toUpperCase());
const avatarUrl = computed(() => authStore.user?.avatar_url || '');

function quickLinkMeta(key) {
    const meta = {
        users: { label: t('dashboard.openUsers'), description: t('dashboard.quick.usersDescription'), icon: User },
        roles: { label: t('dashboard.openRoles'), description: t('dashboard.quick.rolesDescription'), icon: Key },
        settings: { label: t('dashboard.openSettings'), description: t('dashboard.quick.settingsDescription'), icon: Setting },
        audit_logs: { label: t('dashboard.openAuditLogs'), description: t('dashboard.quick.auditLogsDescription'), icon: Document },
    };

    return meta[key] || { label: key, description: '', icon: Document };
}

function getErrorMessage(error) {
    return error?.response?.data?.message || error?.message || t('dashboard.loadError');
}

async function fetchDashboard() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const { data } = await dashboardService.getDashboard();

        stats.value = data.stats || {};
        quickLinks.value = data.quick_links || [];
        recentAuditLogs.value = data.recent_audit_logs || [];
    } catch (error) {
        errorMessage.value = getErrorMessage(error);
    } finally {
        loading.value = false;
    }
}

onMounted(fetchDashboard);
</script>
