<template>
    <el-dialog
        :model-value="modelValue"
        :title="mode === 'create' ? t('roles.create') : t('roles.edit')"
        width="760px"
        @closed="resetForm"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <el-form label-position="top">
            <el-alert
                v-if="isSystemRole"
                :closable="false"
                :title="t('roles.form.systemRoleHint')"
                class="mb-4"
                show-icon
                type="info"
            />

            <el-form-item :error="fieldError('name')" :label="t('roles.form.name')">
                <el-input v-model="form.name" :disabled="isSystemRole" />
            </el-form-item>

            <el-form-item :error="fieldError('permissions')" :label="t('roles.form.permissions')">
                <div class="grid w-full gap-3 md:grid-cols-2">
                    <section
                        v-for="(items, group) in permissions"
                        :key="group"
                        class="rounded-md border border-gray-200 p-3"
                    >
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <div class="text-sm font-semibold text-gray-800">
                                {{ t(`permissions.groups.${group}`, t('permissions.groups.other')) }}
                            </div>
                            <el-checkbox
                                :model-value="isGroupSelected(items)"
                                :indeterminate="isGroupIndeterminate(items)"
                                @change="toggleGroup(items, $event)"
                            >
                                {{ t('roles.form.selectAll') }}
                            </el-checkbox>
                        </div>

                        <el-checkbox-group v-model="form.permissions" class="flex flex-col gap-1">
                            <el-checkbox
                                v-for="permission in items"
                                :key="permission.name"
                                :disabled="isCriticalAdminPermission(permission.name)"
                                :label="permission.name"
                            >
                                {{ permission.label }}
                            </el-checkbox>
                        </el-checkbox-group>
                    </section>
                </div>
            </el-form-item>
        </el-form>

        <template #footer>
            <el-button @click="emit('update:modelValue', false)">{{ t('common.cancel') }}</el-button>
            <el-button :loading="saving" type="primary" @click="save">
                {{ t('common.save') }}
            </el-button>
        </template>
    </el-dialog>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { ElMessage } from 'element-plus';
import { useI18n } from 'vue-i18n';
import * as roleService from '../../../../services/roleService';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    role: { type: Object, default: null },
    permissions: { type: Object, default: () => ({}) },
    mode: { type: String, default: 'create' },
});

const emit = defineEmits(['update:modelValue', 'saved']);
const { t } = useI18n();
const saving = ref(false);
const errors = ref({});
const criticalAdminPermissions = ['admin.access', 'roles.view', 'roles.update'];

const form = reactive({
    name: '',
    permissions: [],
});

const isSystemRole = computed(() => Boolean(props.role?.is_system));
const isAdminRole = computed(() => props.role?.name === 'admin');

watch(
    () => [props.modelValue, props.role, props.mode],
    () => {
        if (props.modelValue) {
            form.name = props.role?.name || '';
            form.permissions = [...(props.role?.permissions || [])];
            errors.value = {};
        }
    },
    { immediate: true },
);

function resetForm() {
    errors.value = {};
    form.name = '';
    form.permissions = [];
}

function fieldError(field) {
    const value = errors.value?.[field];

    if (Array.isArray(value)) {
        return value[0] || '';
    }

    return typeof value === 'string' ? value : '';
}

function isCriticalAdminPermission(permission) {
    return isAdminRole.value && criticalAdminPermissions.includes(permission);
}

function isGroupSelected(items) {
    return items.every((permission) => form.permissions.includes(permission.name));
}

function isGroupIndeterminate(items) {
    const selectedCount = items.filter((permission) => form.permissions.includes(permission.name)).length;

    return selectedCount > 0 && selectedCount < items.length;
}

function toggleGroup(items, checked) {
    const names = items.map((permission) => permission.name);

    if (checked) {
        form.permissions = [...new Set([...form.permissions, ...names])];
        return;
    }

    form.permissions = form.permissions.filter((permission) => {
        if (isCriticalAdminPermission(permission)) {
            return true;
        }

        return !names.includes(permission);
    });
}

function payload() {
    return {
        name: form.name,
        permissions: form.permissions,
    };
}

function errorMessage(error) {
    return error?.response?.data?.message || error?.message || t('common.error');
}

async function save() {
    saving.value = true;
    errors.value = {};

    try {
        const response = props.mode === 'create'
            ? await roleService.createRole(payload())
            : await roleService.updateRole(props.role.id, payload());

        ElMessage.success(response.data?.message || t('roles.messages.updated'));
        emit('saved');
        emit('update:modelValue', false);
    } catch (error) {
        errors.value = error?.response?.data?.errors || {};
        ElMessage.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}
</script>
