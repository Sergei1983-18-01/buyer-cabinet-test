<template>
    <div class="space-y-5">
        <PageHeader :description="t('auditLogs.description')" :title="t('auditLogs.title')" />

        <PageCard>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-6">
                <el-input
                    v-model="filters.search"
                    class="xl:col-span-2"
                    clearable
                    :placeholder="t('auditLogs.filters.search')"
                    @keyup.enter="fetchLogs"
                />
                <el-select v-model="filters.action" clearable :placeholder="t('auditLogs.filters.action')" teleported>
                    <el-option v-for="action in actions" :key="action" :label="action" :value="action" />
                </el-select>
                <el-date-picker
                    v-model="filters.date_from"
                    class="w-full"
                    format="YYYY-MM-DD"
                    type="date"
                    value-format="YYYY-MM-DD"
                    :placeholder="t('auditLogs.filters.dateFrom')"
                />
                <el-date-picker
                    v-model="filters.date_to"
                    class="w-full"
                    format="YYYY-MM-DD"
                    type="date"
                    value-format="YYYY-MM-DD"
                    :placeholder="t('auditLogs.filters.dateTo')"
                />
                <div class="flex gap-2 md:col-span-2 md:justify-end xl:col-span-1">
                    <el-button class="flex-1 md:flex-none" type="primary" @click="fetchLogs">{{ t('common.search') }}</el-button>
                    <el-button class="flex-1 md:flex-none" @click="resetFilters">{{ t('common.reset') }}</el-button>
                </div>
            </div>
        </PageCard>

        <PageCard :padded="false">
            <el-table v-loading="loading" :data="logs" row-class-name="admin-table-row" stripe @sort-change="handleSortChange">
                <el-table-column :label="t('auditLogs.table.id')" prop="id" sortable="custom" width="90" />
                <el-table-column :label="t('auditLogs.table.date')" min-width="165" prop="created_at" sortable="custom">
                    <template #default="{ row }">{{ formatDateTime(row.created_at) }}</template>
                </el-table-column>
                <el-table-column :label="t('auditLogs.table.user')" min-width="180">
                    <template #default="{ row }">
                        <div v-if="row.user">
                            <div class="font-medium text-gray-900">{{ row.user.name }}</div>
                            <div class="text-xs text-gray-500">{{ row.user.email }}</div>
                        </div>
                        <span v-else class="text-gray-400">—</span>
                    </template>
                </el-table-column>
                <el-table-column :label="t('auditLogs.table.action')" min-width="170" prop="action" sortable="custom">
                    <template #default="{ row }">
                        <el-tag effect="plain" size="small">{{ row.action }}</el-tag>
                    </template>
                </el-table-column>
                <el-table-column :label="t('auditLogs.table.subject')" min-width="140">
                    <template #default="{ row }">
                        <span class="text-sm text-slate-700">{{ row.subject_label || '—' }}</span>
                    </template>
                </el-table-column>
                <el-table-column :label="t('auditLogs.table.ip')" width="130">
                    <template #default="{ row }">
                        <span class="font-mono text-xs text-slate-600">{{ row.ip_address || '—' }}</span>
                    </template>
                </el-table-column>
                <el-table-column :label="t('auditLogs.table.description')" min-width="240">
                    <template #default="{ row }">
                        <div class="max-w-md truncate text-sm text-slate-600">{{ row.description || '—' }}</div>
                    </template>
                </el-table-column>
                <el-table-column :label="t('auditLogs.table.actions')" align="right" fixed="right" width="120">
                    <template #default="{ row }">
                        <el-button plain size="small" @click="openDetails(row)">{{ t('common.details') }}</el-button>
                    </template>
                </el-table-column>
            </el-table>

            <div v-if="!loading && logs.length === 0" class="p-8 text-center text-sm text-gray-500">
                {{ t('auditLogs.empty') }}
            </div>

            <div class="flex overflow-x-auto border-t border-slate-100 p-4 sm:justify-end">
                <el-pagination
                    background
                    layout="prev, pager, next, sizes, total"
                    :current-page="pagination.page"
                    :page-size="pagination.per_page"
                    :page-sizes="[20, 50, 100]"
                    :total="pagination.total"
                    @current-change="changePage"
                    @size-change="changePageSize"
                />
            </div>
        </PageCard>

        <el-drawer v-model="detailsOpen" :title="t('auditLogs.details.title')" size="520px">
            <div v-if="selectedLog" class="space-y-4 text-sm">
                <div>
                    <div class="text-xs font-medium uppercase text-gray-500">{{ t('auditLogs.table.action') }}</div>
                    <div class="mt-1 text-gray-900">{{ selectedLog.action }}</div>
                </div>
                <div>
                    <div class="text-xs font-medium uppercase text-gray-500">{{ t('auditLogs.table.user') }}</div>
                    <div class="mt-1 text-gray-900">
                        {{ selectedLog.user ? `${selectedLog.user.name} (${selectedLog.user.email})` : '—' }}
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <div class="text-xs font-medium uppercase text-gray-500">{{ t('auditLogs.table.subject') }}</div>
                        <div class="mt-1 text-gray-900">{{ selectedLog.subject_label || '—' }}</div>
                    </div>
                    <div>
                        <div class="text-xs font-medium uppercase text-gray-500">{{ t('auditLogs.table.ip') }}</div>
                        <div class="mt-1 text-gray-900">{{ selectedLog.ip_address || '—' }}</div>
                    </div>
                </div>
                <div>
                    <div class="text-xs font-medium uppercase text-gray-500">{{ t('auditLogs.details.userAgent') }}</div>
                    <div class="mt-1 break-words text-gray-900">{{ selectedLog.user_agent || '—' }}</div>
                </div>
                <div>
                    <div class="mb-2 text-xs font-medium uppercase text-gray-500">{{ t('auditLogs.details.properties') }}</div>
                    <pre class="overflow-auto rounded-md bg-gray-950 p-3 text-xs text-gray-100">{{ formattedProperties }}</pre>
                </div>
            </div>
        </el-drawer>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { ElMessage } from 'element-plus';
import { useI18n } from 'vue-i18n';
import PageCard from '../../../components/common/PageCard.vue';
import PageHeader from '../../../components/common/PageHeader.vue';
import * as auditLogService from '../../../services/auditLogService';
import { formatDateTime } from '../../../utils/date';

const { t } = useI18n();
const loading = ref(false);
const logs = ref([]);
const actions = ref([]);
const selectedLog = ref(null);
const detailsOpen = ref(false);

const filters = reactive({
    search: '',
    action: '',
    date_from: '',
    date_to: '',
    sort: 'created_at',
    dir: 'desc',
});

const pagination = reactive({
    page: 1,
    per_page: 20,
    total: 0,
});

const formattedProperties = computed(() => JSON.stringify(selectedLog.value?.properties || {}, null, 2));

function errorMessage(error) {
    return error?.response?.data?.message || error?.message || t('common.error');
}

function params() {
    return {
        ...filters,
        page: pagination.page,
        per_page: pagination.per_page,
    };
}

async function fetchLogs() {
    loading.value = true;

    try {
        const { data } = await auditLogService.getLogs(params());
        logs.value = data.data || [];
        pagination.total = data.meta?.total || 0;
        pagination.page = data.meta?.current_page || 1;
        pagination.per_page = data.meta?.per_page || 20;
    } catch (error) {
        ElMessage.error(errorMessage(error));
    } finally {
        loading.value = false;
    }
}

async function fetchActions() {
    try {
        const { data } = await auditLogService.getActions();
        actions.value = data.actions || [];
    } catch (error) {
        ElMessage.error(errorMessage(error));
    }
}

function resetFilters() {
    filters.search = '';
    filters.action = '';
    filters.date_from = '';
    filters.date_to = '';
    filters.sort = 'created_at';
    filters.dir = 'desc';
    pagination.page = 1;
    fetchLogs();
}

function handleSortChange({ prop, order }) {
    filters.sort = prop || 'created_at';
    filters.dir = order === 'ascending' ? 'asc' : 'desc';
    pagination.page = 1;
    fetchLogs();
}

function changePage(page) {
    pagination.page = page;
    fetchLogs();
}

function changePageSize(size) {
    pagination.per_page = size;
    pagination.page = 1;
    fetchLogs();
}

function openDetails(log) {
    selectedLog.value = log;
    detailsOpen.value = true;
}

onMounted(async () => {
    await Promise.all([fetchLogs(), fetchActions()]);
});
</script>
