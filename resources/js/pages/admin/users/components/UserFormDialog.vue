<template>
    <el-dialog :model-value="modelValue" :title="dialogTitle" width="760px" @closed="resetForm" @update:model-value="emit('update:modelValue', $event)">
        <el-form ref="formRef" :model="form" :rules="rules" label-position="top">
            <div class="grid gap-4 md:grid-cols-2">
                <el-form-item :error="fieldError('name')" :label="t('users.form.name')" prop="name">
                    <el-input v-model="form.name" />
                </el-form-item>
                <el-form-item :error="fieldError('email')" :label="t('users.form.email')" prop="email">
                    <el-input v-model="form.email" autocomplete="email" />
                </el-form-item>
                <el-form-item :error="fieldError('first_name')" :label="t('users.form.firstName')">
                    <el-input v-model="form.first_name" />
                </el-form-item>
                <el-form-item :error="fieldError('last_name')" :label="t('users.form.lastName')">
                    <el-input v-model="form.last_name" />
                </el-form-item>
                <el-form-item :error="fieldError('middle_name')" :label="t('users.form.middleName')">
                    <el-input v-model="form.middle_name" />
                </el-form-item>
                <el-form-item :error="fieldError('phone')" :label="t('users.form.phone')">
                    <el-input v-model="form.phone" />
                </el-form-item>
                <el-form-item :error="fieldError('gender')" :label="t('users.form.gender')">
                    <el-select v-model="form.gender" clearable class="w-full">
                        <el-option label="Male" value="male" />
                        <el-option label="Female" value="female" />
                        <el-option label="Other" value="other" />
                    </el-select>
                </el-form-item>
                <el-form-item :error="fieldError('locale')" :label="t('users.form.locale')">
                    <el-select v-model="form.locale" clearable class="w-full">
                        <el-option label="RU" value="ru" />
                        <el-option label="EN" value="en" />
                    </el-select>
                </el-form-item>
                <el-form-item :error="fieldError('roles')" :label="t('users.form.roles')" prop="roles">
                    <el-select v-model="form.roles" multiple class="w-full">
                        <el-option v-for="role in roles" :key="role.name" :label="role.label" :value="role.name" />
                    </el-select>
                </el-form-item>
                <el-form-item :label="t('users.form.isActive')">
                    <el-switch v-model="form.is_active" />
                </el-form-item>
                <template v-if="mode === 'create'">
                    <el-form-item :error="fieldError('password')" :label="t('users.form.password')" prop="password">
                        <el-input v-model="form.password" show-password type="password" autocomplete="new-password" />
                    </el-form-item>
                    <el-form-item :error="fieldError('password_confirmation')" :label="t('users.form.passwordConfirmation')" prop="password_confirmation">
                        <el-input v-model="form.password_confirmation" show-password type="password" autocomplete="new-password" />
                    </el-form-item>
                </template>
            </div>

            <el-collapse class="mt-2">
                <el-collapse-item :title="t('users.form.telegramSection')" name="telegram">
                    <div class="grid gap-4 md:grid-cols-2">
                        <el-form-item :error="fieldError('telegram_id')" :label="t('users.form.telegramId')">
                            <el-input v-model="form.telegram_id" />
                        </el-form-item>
                        <el-form-item :error="fieldError('telegram_username')" :label="t('users.form.telegramUsername')">
                            <el-input v-model="form.telegram_username" />
                        </el-form-item>
                        <el-form-item :error="fieldError('telegram_first_name')" :label="t('users.form.telegramFirstName')">
                            <el-input v-model="form.telegram_first_name" />
                        </el-form-item>
                        <el-form-item :error="fieldError('telegram_last_name')" :label="t('users.form.telegramLastName')">
                            <el-input v-model="form.telegram_last_name" />
                        </el-form-item>
                        <el-form-item class="md:col-span-2" :error="fieldError('telegram_photo_url')" :label="t('users.form.telegramPhotoUrl')">
                            <el-input v-model="form.telegram_photo_url" />
                        </el-form-item>
                        <el-form-item :error="fieldError('telegram_bot_connected_at')" :label="t('users.form.telegramBotConnectedAt')">
                            <el-date-picker v-model="form.telegram_bot_connected_at" class="w-full" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
                        </el-form-item>
                        <el-form-item :error="fieldError('telegram_channel_id')" :label="t('users.form.telegramChannelId')">
                            <el-input v-model="form.telegram_channel_id" />
                        </el-form-item>
                        <el-form-item :error="fieldError('telegram_channel_username')" :label="t('users.form.telegramChannelUsername')">
                            <el-input v-model="form.telegram_channel_username" />
                        </el-form-item>
                        <el-form-item :error="fieldError('telegram_channel_title')" :label="t('users.form.telegramChannelTitle')">
                            <el-input v-model="form.telegram_channel_title" />
                        </el-form-item>
                        <el-form-item :error="fieldError('telegram_channel_connected_at')" :label="t('users.form.telegramChannelConnectedAt')">
                            <el-date-picker v-model="form.telegram_channel_connected_at" class="w-full" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
                        </el-form-item>
                    </div>
                </el-collapse-item>
            </el-collapse>
        </el-form>

        <template #footer>
            <el-button :disabled="loading" @click="emit('update:modelValue', false)">{{ t('common.cancel') }}</el-button>
            <el-button :loading="loading" type="primary" @click="submit">{{ t('common.save') }}</el-button>
        </template>
    </el-dialog>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { ElMessage } from 'element-plus';
import { useI18n } from 'vue-i18n';
import * as userService from '../../../../services/userService';
import { getStoredLocale } from '../../../../i18n';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    user: { type: Object, default: null },
    roles: { type: Array, default: () => [] },
    mode: { type: String, default: 'create' },
});

const emit = defineEmits(['update:modelValue', 'saved']);
const { t } = useI18n();
const formRef = ref(null);
const loading = ref(false);
const serverErrors = ref({});

const emptyForm = () => ({
    name: '',
    first_name: '',
    last_name: '',
    middle_name: '',
    email: '',
    phone: '',
    gender: null,
    locale: getStoredLocale(),
    is_active: true,
    roles: ['user'],
    password: '',
    password_confirmation: '',
    telegram_id: '',
    telegram_username: '',
    telegram_first_name: '',
    telegram_last_name: '',
    telegram_photo_url: '',
    telegram_bot_connected_at: null,
    telegram_channel_id: '',
    telegram_channel_username: '',
    telegram_channel_title: '',
    telegram_channel_connected_at: null,
});

const form = reactive(emptyForm());
const dialogTitle = computed(() => (props.mode === 'create' ? t('users.create') : t('users.edit')));
const rules = computed(() => ({
    name: [{ required: true, message: t('users.form.name'), trigger: 'blur' }],
    email: [{ required: true, message: t('validation.emailRequired'), trigger: 'blur' }],
    roles: [{ required: true, type: 'array', message: t('users.form.roles'), trigger: 'change' }],
    password: props.mode === 'create' ? [{ required: true, message: t('validation.passwordRequired'), trigger: 'blur' }] : [],
    password_confirmation: props.mode === 'create' ? [{ required: true, message: t('validation.passwordRequired'), trigger: 'blur' }] : [],
}));

watch(
    () => props.modelValue,
    (isOpen) => {
        if (isOpen) {
            hydrateForm();
        }
    },
);

function hydrateForm() {
    Object.assign(form, emptyForm(), props.user || {});
    form.roles = props.user?.roles?.length ? [...props.user.roles] : ['user'];
    form.password = '';
    form.password_confirmation = '';
    serverErrors.value = {};
}

function resetForm() {
    formRef.value?.clearValidate();
    serverErrors.value = {};
}

function fieldError(field) {
    return serverErrors.value[field]?.[0] || '';
}

function payload() {
    const data = { ...form };

    if (props.mode === 'edit') {
        delete data.password;
        delete data.password_confirmation;
    }

    return data;
}

async function submit() {
    await formRef.value.validate();
    loading.value = true;
    serverErrors.value = {};

    try {
        const response = props.mode === 'create'
            ? await userService.createUser(payload())
            : await userService.updateUser(props.user.id, payload());

        ElMessage.success(response.data.message || t('users.messages.saved'));
        emit('update:modelValue', false);
        emit('saved');
    } catch (error) {
        serverErrors.value = error.response?.data?.errors || {};
        ElMessage.error(error.response?.data?.message || t('common.error'));
    } finally {
        loading.value = false;
    }
}
</script>
