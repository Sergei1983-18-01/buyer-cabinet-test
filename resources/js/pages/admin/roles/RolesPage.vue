<template>
    <div class="space-y-5">
        <PageHeader :title="t('roles.title')">
            <template #actions>
                <el-button v-if="authStore.hasPermission('roles.create')" type="primary" @click="openCreate">
                    {{ t('roles.create') }}
                </el-button>
            </template>
        </PageHeader>

        <PageCard :padded="false">
            <el-table v-loading="loading" :data="roles" row-class-name="admin-table-row" stripe>
                <el-table-column label="ID" prop="id" width="80" />
                <el-table-column :label="t('roles.name')" min-width="180">
                    <template #default="{ row }">
                        <div class="font-medium text-gray-900">{{ row.label }}</div>
                        <div class="text-xs text-gray-500">{{ row.name }}</div>
                    </template>
                </el-table-column>
                <el-table-column :label="t('roles.permissionsCount')" width="160">
                    <template #default="{ row }">{{ row.permissions?.length || 0 }}</template>
                </el-table-column>
                <el-table-column :label="t('roles.usersCount')" prop="users_count" width="130" />
                <el-table-column :label="t('roles.system')" width="120">
                    <template #default="{ row }">
                        <el-tag v-if="row.is_system" size="small" type="warning">{{ t('roles.system') }}</el-tag>
                        <el-tag v-else effect="plain" size="small">{{ t('roles.notSystem') }}</el-tag>
                    </template>
                </el-table-column>
                <el-table-column :label="t('roles.createdAt')" min-width="170">
                    <template #default="{ row }">{{ formatDateTime(row.created_at) }}</template>
                </el-table-column>
                <el-table-column :label="t('roles.actions')" align="right" fixed="right" width="150">
                    <template #default="{ row }">
                        <div class="flex justify-end gap-2">
                            <el-button
                                v-if="authStore.hasPermission('roles.update')"
                                plain
                                size="small"
                                @click="openEdit(row)"
                            >
                                {{ t('common.edit') }}
                            </el-button>
                            <el-button
                                v-if="canDelete(row)"
                                size="small"
                                type="danger"
                                @click="confirmDelete(row)"
                            >
                                {{ t('common.delete') }}
                            </el-button>
                        </div>
                    </template>
                </el-table-column>
            </el-table>

            <div v-if="!loading && roles.length === 0" class="p-8 text-center text-sm text-gray-500">
                {{ t('roles.empty') }}
            </div>
        </PageCard>

        <RoleFormDialog
            v-model="dialogOpen"
            :mode="dialogMode"
            :permissions="permissions"
            :role="selectedRole"
            @saved="fetchRoles"
        />
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { useI18n } from 'vue-i18n';
import PageCard from '../../../components/common/PageCard.vue';
import PageHeader from '../../../components/common/PageHeader.vue';
import { useAuthStore } from '../../../stores/auth';
import * as roleService from '../../../services/roleService';
import { formatDateTime } from '../../../utils/date';
import RoleFormDialog from './components/RoleFormDialog.vue';

const { t } = useI18n();
const authStore = useAuthStore();

const roles = ref([]);
const permissions = ref({});
const loading = ref(false);
const dialogOpen = ref(false);
const dialogMode = ref('create');
const selectedRole = ref(null);

function errorMessage(error) {
    return error?.response?.data?.message || error?.message || t('common.error');
}

function canDelete(role) {
    return authStore.hasPermission('roles.delete') && !role.is_system && Number(role.users_count || 0) === 0;
}

async function fetchRoles() {
    loading.value = true;

    try {
        const { data } = await roleService.getRoles();
        roles.value = data;
    } catch (error) {
        ElMessage.error(errorMessage(error));
    } finally {
        loading.value = false;
    }
}

async function fetchPermissions() {
    const { data } = await roleService.getPermissions();
    permissions.value = data.permissions || {};
}

function openCreate() {
    selectedRole.value = null;
    dialogMode.value = 'create';
    dialogOpen.value = true;
}

function openEdit(role) {
    selectedRole.value = role;
    dialogMode.value = 'edit';
    dialogOpen.value = true;
}

async function confirmDelete(role) {
    try {
        await ElMessageBox.confirm(t('roles.messages.deleteConfirm'), t('roles.delete'), {
            type: 'warning',
            confirmButtonText: t('common.delete'),
            cancelButtonText: t('common.cancel'),
        });

        const { data } = await roleService.deleteRole(role.id);
        ElMessage.success(data.message || t('roles.messages.deleted'));
        await fetchRoles();
    } catch (error) {
        if (error === 'cancel' || error === 'close') {
            return;
        }

        ElMessage.error(errorMessage(error));
    }
}

onMounted(async () => {
    await Promise.all([fetchRoles(), fetchPermissions()]);
});
</script>
