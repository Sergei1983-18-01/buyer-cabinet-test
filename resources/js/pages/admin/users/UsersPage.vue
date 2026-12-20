<template>
    <section class="space-y-4">
        <PageHeader :title="t('users.title')">
            <template #actions>
                <el-button v-if="authStore.hasPermission('users.create')" type="primary" @click="openCreate">
                    {{ t('users.create') }}
                </el-button>
            </template>
        </PageHeader>

        <el-alert v-if="!authStore.hasPermission('users.view')" :closable="false" show-icon type="warning">
            {{ t('users.noPermission') }}
        </el-alert>

        <template v-else>
            <PageCard>
                <div class="users-filter-grid">
                    <el-input v-model="filters.search" clearable :placeholder="t('users.filters.search')" @keyup.enter="reload">
                        <template #prefix>
                            <el-icon><Search /></el-icon>
                        </template>
                    </el-input>
                    <el-select v-model="filters.role" clearable :placeholder="t('users.filters.role')" teleported>
                        <el-option v-for="role in roles" :key="role.name" :label="role.label" :value="role.name" />
                    </el-select>
                    <el-select v-model="filters.is_active" clearable :placeholder="t('users.filters.status')" teleported>
                        <el-option :label="t('users.status.active')" value="1" />
                        <el-option :label="t('users.status.inactive')" value="0" />
                    </el-select>
                    <el-select v-model="filters.gender" clearable :placeholder="t('users.filters.gender')" teleported>
                        <el-option label="Male" value="male" />
                        <el-option label="Female" value="female" />
                        <el-option label="Other" value="other" />
                    </el-select>
                    <el-select v-model="filters.locale" clearable :placeholder="t('users.filters.locale')" teleported>
                        <el-option label="RU" value="ru" />
                        <el-option label="EN" value="en" />
                    </el-select>
                    <el-select v-model="filters.telegram_bot_connected" clearable :placeholder="t('users.filters.telegramBot')" teleported>
                        <el-option :label="t('users.telegram.connected')" value="1" />
                        <el-option :label="t('users.telegram.notConnected')" value="0" />
                    </el-select>
                    <el-select v-model="filters.telegram_channel_connected" clearable :placeholder="t('users.filters.telegramChannel')" teleported>
                        <el-option :label="t('users.telegram.connected')" value="1" />
                        <el-option :label="t('users.telegram.notConnected')" value="0" />
                    </el-select>
                    <div class="flex gap-2 md:justify-end">
                        <el-button class="min-w-10" type="primary" @click="reload">
                            <el-icon><Search /></el-icon>
                            <span class="hidden 2xl:inline">{{ t('common.search') }}</span>
                        </el-button>
                        <el-button class="min-w-10" @click="resetFilters">
                            <el-icon><Refresh /></el-icon>
                            <span class="hidden 2xl:inline">{{ t('users.filters.reset') }}</span>
                        </el-button>
                    </div>
                </div>
            </PageCard>

            <PageCard :padded="false">
                <el-table
                    v-loading="loading"
                    class="users-table"
                    :data="users"
                    empty-text="—"
                    row-class-name="users-table-row"
                    stripe
                    @sort-change="sortChange"
                >
                    <el-table-column prop="id" label="ID" sortable="custom" width="64" />
                    <el-table-column :label="t('users.table.user')" min-width="250">
                        <template #default="{ row }">
                            <div class="leading-tight">
                                <div class="font-medium text-gray-900">{{ row.name }}</div>
                                <div class="mt-0.5 text-xs text-gray-500">{{ row.email }}</div>
                                <div class="mt-0.5 text-xs text-gray-500">{{ row.phone || '—' }}</div>
                            </div>
                        </template>
                    </el-table-column>
                    <el-table-column :label="t('users.table.roles')" min-width="130">
                        <template #default="{ row }">
                            <div class="flex flex-wrap gap-1">
                                <el-tag v-for="role in row.roles" :key="role" effect="plain" size="small">{{ role }}</el-tag>
                            </div>
                        </template>
                    </el-table-column>
                    <el-table-column prop="is_active" :label="t('users.table.status')" sortable="custom" width="142">
                        <template #default="{ row }">
                            <div class="flex items-center gap-2">
                                <el-tag class="status-tag" :type="row.is_active ? 'success' : 'info'" effect="light" size="small">
                                    {{ row.is_active ? t('users.status.active') : t('users.status.inactive') }}
                                </el-tag>
                                <el-switch
                                    v-if="authStore.hasPermission('users.change_status')"
                                    :model-value="row.is_active"
                                    :loading="statusLoadingId === row.id"
                                    @change="changeStatus(row, $event)"
                                />
                            </div>
                        </template>
                    </el-table-column>
                    <el-table-column prop="locale" :label="t('users.table.language')" sortable="custom" width="110">
                        <template #default="{ row }">{{ (row.locale || 'ru').toUpperCase() }}</template>
                    </el-table-column>
                    <el-table-column :label="t('users.table.telegramBot')" min-width="150">
                        <template #default="{ row }">
                            <el-tag class="connection-tag" :type="row.telegram_bot_connected_at ? 'success' : 'info'" effect="plain" size="small">
                                {{ row.telegram_bot_connected_at ? t('users.telegram.connected') : t('users.telegram.notConnected') }}
                            </el-tag>
                            <div class="mt-1 text-xs text-gray-500">{{ row.telegram_username || '—' }}</div>
                        </template>
                    </el-table-column>
                    <el-table-column :label="t('users.table.telegramChannel')" min-width="160">
                        <template #default="{ row }">
                            <el-tag class="connection-tag" :type="row.telegram_channel_connected_at ? 'success' : 'info'" effect="plain" size="small">
                                {{ row.telegram_channel_connected_at ? t('users.telegram.connected') : t('users.telegram.notConnected') }}
                            </el-tag>
                            <div class="mt-1 text-xs text-gray-500">
                                {{ row.telegram_channel_username || row.telegram_channel_title || '—' }}
                            </div>
                        </template>
                    </el-table-column>
                    <el-table-column prop="last_login_at" :label="t('users.table.lastLogin')" sortable="custom" min-width="160">
                        <template #default="{ row }">{{ formatDateTime(row.last_login_at) }}</template>
                    </el-table-column>
                    <el-table-column prop="created_at" :label="t('users.table.createdAt')" sortable="custom" min-width="160">
                        <template #default="{ row }">{{ formatDateTime(row.created_at) }}</template>
                    </el-table-column>
                    <el-table-column fixed="right" align="center" :label="t('users.table.actions')" width="72">
                        <template #default="{ row }">
                            <el-dropdown v-if="hasRowActions" trigger="click" @command="handleRowCommand(row, $event)">
                                <el-button circle class="action-more-button" size="small">
                                    <el-icon><MoreFilled /></el-icon>
                                </el-button>
                                <template #dropdown>
                                    <el-dropdown-menu>
                                        <el-dropdown-item v-if="authStore.hasPermission('users.update')" command="edit">
                                            <el-icon><Edit /></el-icon>
                                            {{ t('common.edit') }}
                                        </el-dropdown-item>
                                        <el-dropdown-item v-if="authStore.hasPermission('users.change_password')" command="password">
                                            <el-icon><Lock /></el-icon>
                                            {{ t('users.changePassword') }}
                                        </el-dropdown-item>
                                        <el-dropdown-item v-if="authStore.hasPermission('users.delete')" class="danger-dropdown-item" command="delete" divided>
                                            <el-icon><Delete /></el-icon>
                                            {{ t('common.delete') }}
                                        </el-dropdown-item>
                                    </el-dropdown-menu>
                                </template>
                            </el-dropdown>
                            <span v-else class="text-gray-400">—</span>
                        </template>
                    </el-table-column>
                </el-table>

                <div class="flex overflow-x-auto border-t border-slate-100 p-4 sm:justify-end">
                    <el-pagination
                        v-model:current-page="pagination.current_page"
                        v-model:page-size="pagination.per_page"
                        background
                        layout="total, sizes, prev, pager, next"
                        :page-sizes="[15, 30, 50, 100]"
                        :total="pagination.total"
                        @current-change="fetchUsers"
                        @size-change="sizeChange"
                    />
                </div>
            </PageCard>
        </template>

        <UserFormDialog v-model="formDialogOpen" :mode="formMode" :roles="roles" :user="selectedUser" @saved="fetchUsers" />
        <UserPasswordDialog v-model="passwordDialogOpen" :user="selectedUser" @saved="fetchUsers" />
    </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { Delete, Edit, Lock, MoreFilled, Refresh, Search } from '@element-plus/icons-vue';
import { useI18n } from 'vue-i18n';
import PageCard from '../../../components/common/PageCard.vue';
import PageHeader from '../../../components/common/PageHeader.vue';
import { useAuthStore } from '../../../stores/auth';
import * as roleService from '../../../services/roleService';
import * as userService from '../../../services/userService';
import { formatDateTime } from '../../../utils/date';
import UserFormDialog from './components/UserFormDialog.vue';
import UserPasswordDialog from './components/UserPasswordDialog.vue';

const { t, locale } = useI18n();
const authStore = useAuthStore();
const users = ref([]);
const roles = ref([]);
const loading = ref(false);
const statusLoadingId = ref(null);
const formDialogOpen = ref(false);
const passwordDialogOpen = ref(false);
const formMode = ref('create');
const selectedUser = ref(null);
const filters = reactive({
    search: '',
    role: '',
    is_active: '',
    gender: '',
    locale: '',
    telegram_bot_connected: '',
    telegram_channel_connected: '',
    sort: 'id',
    dir: 'desc',
});
const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
});
const hasRowActions = computed(() => authStore.hasAnyPermission(['users.update', 'users.change_password', 'users.delete']));

onMounted(async () => {
    if (authStore.hasPermission('users.view')) {
        await Promise.all([fetchRoles(), fetchUsers()]);
    }
});

watch(locale, () => {
    users.value = [...users.value];
});

function params() {
    return Object.fromEntries(
        Object.entries({
            ...filters,
            page: pagination.current_page,
            per_page: pagination.per_page,
        }).filter(([, value]) => value !== '' && value !== null && value !== undefined),
    );
}

async function fetchRoles() {
    const { data } = await roleService.getRoles();
    roles.value = data;
}

async function fetchUsers() {
    loading.value = true;

    try {
        const { data } = await userService.getUsers(params());

        users.value = data.data;
        Object.assign(pagination, data.meta);
    } catch (error) {
        ElMessage.error(error.response?.data?.message || t('common.error'));
    } finally {
        loading.value = false;
    }
}

function reload() {
    pagination.current_page = 1;
    fetchUsers();
}

function resetFilters() {
    Object.assign(filters, {
        search: '',
        role: '',
        is_active: '',
        gender: '',
        locale: '',
        telegram_bot_connected: '',
        telegram_channel_connected: '',
        sort: 'id',
        dir: 'desc',
    });
    reload();
}

function sizeChange(size) {
    pagination.per_page = size;
    reload();
}

function sortChange({ prop, order }) {
    filters.sort = prop || 'id';
    filters.dir = order === 'ascending' ? 'asc' : 'desc';
    reload();
}

function openCreate() {
    selectedUser.value = null;
    formMode.value = 'create';
    formDialogOpen.value = true;
}

function openEdit(user) {
    selectedUser.value = user;
    formMode.value = 'edit';
    formDialogOpen.value = true;
}

function openPassword(user) {
    selectedUser.value = user;
    passwordDialogOpen.value = true;
}

function handleRowCommand(user, command) {
    if (command === 'edit') {
        openEdit(user);
    }

    if (command === 'password') {
        openPassword(user);
    }

    if (command === 'delete') {
        confirmDelete(user);
    }
}

async function changeStatus(user, isActive) {
    statusLoadingId.value = user.id;

    try {
        const { data } = await userService.updateUserStatus(user.id, isActive);
        ElMessage.success(data.message || t('users.messages.statusUpdated'));
        await fetchUsers();
    } catch (error) {
        ElMessage.error(error.response?.data?.message || t('common.error'));
    } finally {
        statusLoadingId.value = null;
    }
}

async function confirmDelete(user) {
    try {
        await ElMessageBox.confirm(t('users.messages.deleteConfirm'), t('users.delete'), {
            type: 'warning',
            confirmButtonText: t('common.delete'),
            cancelButtonText: t('common.cancel'),
        });

        const { data } = await userService.deleteUser(user.id);

        ElMessage.success(data.message || t('users.messages.deleted'));

        if (users.value.length === 1 && pagination.current_page > 1) {
            pagination.current_page -= 1;
        }

        await fetchUsers();
    } catch (error) {
        if (error !== 'cancel') {
            ElMessage.error(error.response?.data?.message || t('common.error'));
        }
    }
}
</script>

<style scoped>
.users-filter-grid {
    display: grid;
    grid-template-columns: minmax(220px, 1.5fr) repeat(4, minmax(120px, 0.8fr)) repeat(2, minmax(150px, 1fr)) auto;
    gap: 10px;
    align-items: center;
}

.users-table :deep(.el-table__cell) {
    padding-top: 8px;
    padding-bottom: 8px;
}

.users-table :deep(.users-table-row:hover > td.el-table__cell) {
    background-color: #f9fafb;
}

.status-tag,
.connection-tag {
    justify-content: center;
    min-width: 86px;
}

.action-more-button {
    width: 28px;
    height: 28px;
}

.danger-dropdown-item {
    color: #dc2626;
}

.danger-dropdown-item:hover {
    color: #b91c1c;
}

@media (max-width: 1279px) {
    .users-filter-grid {
        grid-template-columns: minmax(220px, 1.4fr) repeat(3, minmax(120px, 1fr));
    }
}

@media (max-width: 767px) {
    .users-filter-grid {
        grid-template-columns: 1fr;
    }
}
</style>
