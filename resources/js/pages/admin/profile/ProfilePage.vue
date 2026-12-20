<template>
    <section v-loading="pageLoading" class="space-y-5">
        <PageHeader :title="t('profile.title')" />

        <el-alert v-if="pageError" :closable="false" show-icon type="error">
            {{ pageError }}
        </el-alert>

        <PageCard>
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-4">
                    <div class="h-16 w-16 shrink-0 overflow-hidden rounded-full bg-blue-600">
                        <img v-if="currentUser.avatar_url" class="h-full w-full object-cover" :src="currentUser.avatar_url" :alt="authStore.userName" />
                        <div v-else class="flex h-full w-full items-center justify-center text-xl font-semibold text-white">
                            {{ initials }}
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="truncate text-2xl font-semibold text-gray-900">{{ authStore.userName }}</h1>
                        <p class="truncate text-sm text-gray-500">{{ currentUser.email || t('common.notSpecified') }}</p>
                        <div class="mt-2 flex flex-wrap gap-1">
                            <el-tag v-for="role in currentRoles" :key="role" effect="plain" size="small">{{ role }}</el-tag>
                        </div>
                    </div>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <el-tag :type="currentUser.is_active ? 'success' : 'info'">
                        {{ currentUser.is_active ? t('common.active') : t('common.inactive') }}
                    </el-tag>
                    <div class="flex flex-wrap gap-2">
                        <el-upload
                            :auto-upload="false"
                            :limit="1"
                            accept=".jpg,.jpeg,.png,.webp"
                            :show-file-list="false"
                            :on-change="uploadAvatar"
                        >
                            <el-button :loading="avatarLoading" size="small" type="primary">
                                {{ t('profile.uploadAvatar') }}
                            </el-button>
                        </el-upload>
                        <el-button v-if="currentUser.avatar_url" :loading="avatarLoading" size="small" type="danger" plain @click="confirmDeleteAvatar">
                            {{ t('profile.deleteAvatar') }}
                        </el-button>
                    </div>
                    <div class="text-xs text-gray-500 sm:hidden">{{ t('profile.avatarUploadHint') }}</div>
                </div>
            </div>
            <div class="mt-3 hidden text-xs text-gray-500 sm:block">{{ t('profile.avatarUploadHint') }}</div>
        </PageCard>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_420px]">
            <div class="space-y-5">
                <PageCard>
                    <h2 class="text-lg font-semibold text-gray-900">{{ t('profile.mainInfo') }}</h2>

                    <el-form ref="profileFormRef" class="mt-4" :model="profileForm" :rules="profileRules" label-position="top">
                        <div class="grid gap-4 md:grid-cols-2">
                            <el-form-item :error="fieldError('name')" :label="t('profile.fields.name')" prop="name">
                                <el-input v-model="profileForm.name" />
                            </el-form-item>
                            <el-form-item :error="fieldError('email')" :label="t('profile.fields.email')" prop="email">
                                <el-input v-model="profileForm.email" autocomplete="email" />
                            </el-form-item>
                            <el-form-item :error="fieldError('first_name')" :label="t('profile.fields.firstName')">
                                <el-input v-model="profileForm.first_name" />
                            </el-form-item>
                            <el-form-item :error="fieldError('last_name')" :label="t('profile.fields.lastName')">
                                <el-input v-model="profileForm.last_name" />
                            </el-form-item>
                            <el-form-item :error="fieldError('middle_name')" :label="t('profile.fields.middleName')">
                                <el-input v-model="profileForm.middle_name" />
                            </el-form-item>
                            <el-form-item :error="fieldError('phone')" :label="t('profile.fields.phone')">
                                <el-input v-model="profileForm.phone" />
                            </el-form-item>
                            <el-form-item :error="fieldError('gender')" :label="t('profile.fields.gender')">
                                <el-select v-model="profileForm.gender" clearable class="w-full">
                                    <el-option label="Male" value="male" />
                                    <el-option label="Female" value="female" />
                                    <el-option label="Other" value="other" />
                                </el-select>
                            </el-form-item>
                            <el-form-item :error="fieldError('locale')" :label="t('profile.fields.locale')">
                                <el-select v-model="profileForm.locale" clearable class="w-full">
                                    <el-option label="RU" value="ru" />
                                    <el-option label="EN" value="en" />
                                </el-select>
                            </el-form-item>
                        </div>

                        <div class="mt-2 flex justify-end">
                            <el-button :loading="profileLoading" type="primary" @click="saveProfile">
                                {{ t('profile.saveProfile') }}
                            </el-button>
                        </div>
                    </el-form>
                </PageCard>

                <PageCard>
                    <h2 class="text-lg font-semibold text-gray-900">{{ t('profile.changePassword') }}</h2>

                    <el-form ref="passwordFormRef" class="mt-4" :model="passwordForm" :rules="passwordRules" label-position="top">
                        <div class="grid gap-4 md:grid-cols-3">
                            <el-form-item :error="fieldError('current_password', 'password')" :label="t('profile.currentPassword')" prop="current_password">
                                <el-input v-model="passwordForm.current_password" show-password type="password" autocomplete="current-password" />
                            </el-form-item>
                            <el-form-item :error="fieldError('password', 'password')" :label="t('profile.newPassword')" prop="password">
                                <el-input v-model="passwordForm.password" show-password type="password" autocomplete="new-password" />
                            </el-form-item>
                            <el-form-item :error="fieldError('password_confirmation', 'password')" :label="t('profile.confirmPassword')" prop="password_confirmation">
                                <el-input v-model="passwordForm.password_confirmation" show-password type="password" autocomplete="new-password" />
                            </el-form-item>
                        </div>

                        <div class="mt-2 flex justify-end">
                            <el-button :loading="passwordLoading" type="primary" @click="savePassword">
                                {{ t('profile.updatePassword') }}
                            </el-button>
                        </div>
                    </el-form>
                </PageCard>
            </div>

            <div class="space-y-5">
                <PageCard>
                    <h2 class="text-lg font-semibold text-gray-900">{{ t('profile.telegram') }}</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div v-for="row in telegramRows" :key="row.label" class="grid grid-cols-[150px_minmax(0,1fr)] gap-3">
                            <dt class="text-gray-500">{{ row.label }}</dt>
                            <dd class="break-words text-gray-900">{{ row.value || t('common.notSpecified') }}</dd>
                        </div>
                    </dl>
                </PageCard>

                <PageCard>
                    <h2 class="text-lg font-semibold text-gray-900">{{ t('profile.permissions') }}</h2>

                    <div class="mt-4">
                        <div class="mb-2 text-xs font-medium uppercase text-gray-500">{{ t('profile.roles') }}</div>
                        <div class="flex flex-wrap gap-1">
                            <el-tag v-for="role in currentRoles" :key="role" effect="plain" size="small">{{ role }}</el-tag>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="mb-2 text-xs font-medium uppercase text-gray-500">{{ t('profile.permissions') }}</div>
                        <div v-if="currentPermissions.length" class="flex flex-wrap gap-1">
                            <el-tag v-for="permission in currentPermissions" :key="permission" effect="plain" size="small" type="info">
                                {{ permission }}
                            </el-tag>
                        </div>
                        <div v-else class="text-sm text-gray-500">{{ t('profile.noPermissions') }}</div>
                    </div>
                </PageCard>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { useI18n } from 'vue-i18n';
import PageCard from '../../../components/common/PageCard.vue';
import PageHeader from '../../../components/common/PageHeader.vue';
import { useAuthStore } from '../../../stores/auth';
import { useLocaleStore } from '../../../stores/locale';
import * as profileService from '../../../services/profileService';
import { formatDateTime } from '../../../utils/date';

const { t } = useI18n();
const authStore = useAuthStore();
const localeStore = useLocaleStore();
const profileFormRef = ref(null);
const passwordFormRef = ref(null);
const pageLoading = ref(false);
const pageError = ref('');
const profileLoading = ref(false);
const passwordLoading = ref(false);
const avatarLoading = ref(false);
const profileErrors = ref({});
const passwordErrors = ref({});
const profileForm = reactive({
    name: '',
    first_name: '',
    last_name: '',
    middle_name: '',
    email: '',
    phone: '',
    gender: null,
    locale: 'ru',
});
const passwordForm = reactive({
    current_password: '',
    password: '',
    password_confirmation: '',
});
const currentUser = computed(() => authStore.user || {});
const currentRoles = computed(() => authStore.userRoles || []);
const currentPermissions = computed(() => authStore.userPermissions || []);
const initials = computed(() => authStore.userName.slice(0, 1).toUpperCase());
const avatarTypes = ['image/jpeg', 'image/png', 'image/webp'];
const telegramRows = computed(() => [
    { label: t('profile.fields.telegramId'), value: currentUser.value.telegram_id },
    { label: t('profile.fields.telegramUsername'), value: currentUser.value.telegram_username },
    { label: t('profile.fields.telegramBotConnectedAt'), value: formatDateTime(currentUser.value.telegram_bot_connected_at) },
    { label: t('profile.fields.telegramChannelId'), value: currentUser.value.telegram_channel_id },
    { label: t('profile.fields.telegramChannelUsername'), value: currentUser.value.telegram_channel_username },
    { label: t('profile.fields.telegramChannelTitle'), value: currentUser.value.telegram_channel_title },
    { label: t('profile.fields.telegramChannelConnectedAt'), value: formatDateTime(currentUser.value.telegram_channel_connected_at) },
]);
const profileRules = computed(() => ({
    name: [{ required: true, message: t('profile.fields.name'), trigger: 'blur' }],
    email: [{ required: true, message: t('validation.emailRequired'), trigger: 'blur' }],
}));
const passwordRules = computed(() => ({
    current_password: [{ required: true, message: t('profile.currentPassword'), trigger: 'blur' }],
    password: [{ required: true, message: t('validation.passwordRequired'), trigger: 'blur' }],
    password_confirmation: [{ required: true, message: t('validation.passwordRequired'), trigger: 'blur' }],
}));

onMounted(async () => {
    if (authStore.user) {
        fillProfile(authStore.user);
    }

    await fetchProfile();
});

function fillProfile(user) {
    Object.assign(profileForm, {
        name: user?.name || '',
        first_name: user?.first_name || '',
        last_name: user?.last_name || '',
        middle_name: user?.middle_name || '',
        email: user?.email || '',
        phone: user?.phone || '',
        gender: user?.gender || null,
        locale: user?.locale || 'ru',
    });
}

function applyUser(user) {
    authStore.setUser(user);
    fillProfile(user);
}

async function fetchProfile() {
    pageLoading.value = true;
    pageError.value = '';

    try {
        const { data } = await profileService.getProfile();

        applyUser(data.user);
    } catch (error) {
        pageError.value = error.response?.data?.message || t('common.error');

        if (!authStore.user) {
            ElMessage.error(pageError.value);
        }
    } finally {
        pageLoading.value = false;
    }
}

function fieldError(field, bag = 'profile') {
    const source = bag === 'password'
        ? (passwordErrors.value || {})
        : (profileErrors.value || {});

    const value = source?.[field];

    if (Array.isArray(value)) {
        return value[0] || '';
    }

    if (typeof value === 'string') {
        return value;
    }

    return '';
}

function validateAvatar(file) {
    if (!avatarTypes.includes(file.type)) {
        ElMessage.error(t('profile.avatarInvalidType'));
        return false;
    }

    if (file.size > 2 * 1024 * 1024) {
        ElMessage.error(t('profile.avatarTooLarge'));
        return false;
    }

    return true;
}

async function uploadAvatar(uploadFile) {
    const file = uploadFile.raw || uploadFile;

    if (!validateAvatar(file)) {
        return;
    }

    avatarLoading.value = true;

    try {
        const { data } = await profileService.updateAvatar(file);

        applyUser(data.user);
        ElMessage.success(data.message || t('profile.avatarUpdated'));
    } catch (error) {
        ElMessage.error(error.response?.data?.message || t('common.error'));
    } finally {
        avatarLoading.value = false;
    }
}

async function confirmDeleteAvatar() {
    try {
        await ElMessageBox.confirm(t('profile.avatarDeleteConfirm'), t('profile.deleteAvatar'), {
            type: 'warning',
            confirmButtonText: t('profile.deleteAvatar'),
            cancelButtonText: t('common.cancel'),
        });

        avatarLoading.value = true;
        const { data } = await profileService.deleteAvatar();

        applyUser(data.user);
        ElMessage.success(data.message || t('profile.avatarDeleted'));
    } catch (error) {
        if (error !== 'cancel') {
            ElMessage.error(error.response?.data?.message || t('common.error'));
        }
    } finally {
        avatarLoading.value = false;
    }
}

async function saveProfile() {
    await profileFormRef.value.validate();
    profileLoading.value = true;
    profileErrors.value = {};

    try {
        const { data } = await profileService.updateProfile({ ...profileForm });

        applyUser(data.user);

        if (data.user?.locale) {
            await localeStore.setLocale(data.user.locale, false);
        }

        ElMessage.success(data.message || t('profile.updated'));
    } catch (error) {
        profileErrors.value = error.response?.data?.errors || {};
        ElMessage.error(error.response?.data?.message || t('common.error'));
    } finally {
        profileLoading.value = false;
    }
}

function clearPasswordForm() {
    passwordForm.current_password = '';
    passwordForm.password = '';
    passwordForm.password_confirmation = '';
    passwordErrors.value = {};
    passwordFormRef.value?.clearValidate();
}

async function savePassword() {
    await passwordFormRef.value.validate();
    passwordLoading.value = true;
    passwordErrors.value = {};

    try {
        const { data } = await profileService.updatePassword({ ...passwordForm });

        ElMessage.success(data.message || t('profile.passwordUpdated'));
        clearPasswordForm();
    } catch (error) {
        passwordErrors.value = error.response?.data?.errors || {};
        ElMessage.error(error.response?.data?.message || t('common.error'));
    } finally {
        passwordLoading.value = false;
    }
}
</script>
