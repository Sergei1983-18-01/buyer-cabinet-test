<template>
    <div class="space-y-5">
        <PageHeader :description="t('settings.appDescription')" :title="t('settings.title')">
            <template #actions>
                <el-button :loading="saving" type="primary" @click="saveSettings">
                    {{ t('common.save') }}
                </el-button>
            </template>
        </PageHeader>

        <el-alert
            v-if="errorMessage"
            :closable="false"
            :title="errorMessage"
            class="rounded-md"
            show-icon
            type="error"
        />

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
            <div class="space-y-5">
                <PageCard>
                    <h3 class="mb-4 text-base font-semibold text-gray-900">{{ t('settings.general') }}</h3>

                    <el-form label-position="top">
                        <div class="grid gap-4 md:grid-cols-2">
                            <el-form-item :error="fieldError('general.app_name')" :label="t('settings.appName')">
                                <el-input v-model="form.general.app_name" />
                            </el-form-item>

                            <el-form-item :error="fieldError('general.default_locale')" :label="t('settings.defaultLocale')">
                                <el-select v-model="form.general.default_locale" class="w-full">
                                    <el-option label="RU" value="ru" />
                                    <el-option label="EN" value="en" />
                                </el-select>
                                <div class="mt-1 text-xs leading-5 text-gray-500">
                                    {{ t('settings.defaultLocaleHint') }}
                                </div>
                            </el-form-item>

                            <el-form-item :error="fieldError('general.timezone')" :label="t('settings.timezone')">
                                <el-input v-model="form.general.timezone" />
                            </el-form-item>

                            <el-form-item :error="fieldError('general.admin_email')" :label="t('settings.adminEmail')">
                                <el-input v-model="form.general.admin_email" />
                            </el-form-item>
                        </div>

                        <el-form-item
                            :error="fieldError('general.app_description')"
                            :label="t('settings.appDescription')"
                        >
                            <el-input v-model="form.general.app_description" :rows="3" type="textarea" />
                        </el-form-item>

                        <el-form-item class="mb-0" :label="t('settings.registrationEnabled')">
                            <el-switch
                                v-model="form.general.registration_enabled"
                                :active-text="t('common.enabled')"
                                :inactive-text="t('common.disabled')"
                            />
                        </el-form-item>
                    </el-form>
                </PageCard>

                <PageCard>
                    <h3 class="mb-4 text-base font-semibold text-gray-900">{{ t('settings.telegram') }}</h3>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-4">
                            <div class="mb-3 text-sm font-medium text-gray-800">{{ t('settings.botEnabled') }}</div>
                            <el-switch
                                v-model="form.telegram.bot_enabled"
                                :active-text="t('common.enabled')"
                                :inactive-text="t('common.disabled')"
                            />
                        </div>

                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-4">
                            <div class="mb-3 text-sm font-medium text-gray-800">{{ t('settings.channelEnabled') }}</div>
                            <el-switch
                                v-model="form.telegram.channel_enabled"
                                :active-text="t('common.enabled')"
                                :inactive-text="t('common.disabled')"
                            />
                        </div>
                    </div>
                </PageCard>
            </div>

            <PageCard>
                <h3 class="mb-4 text-base font-semibold text-gray-900">{{ t('settings.branding') }}</h3>

                <div class="space-y-4">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                        <div class="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ t('settings.logo') }}</div>
                        <div class="mb-4 flex h-32 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-950">
                            <img
                                v-if="logoPreview"
                                :src="logoPreview"
                                alt=""
                                class="max-h-24 max-w-52 object-contain"
                            />
                            <div v-else class="px-3 text-center text-sm font-medium text-gray-500">{{ settingsStore.appName }}</div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <el-upload
                                ref="logoUploadRef"
                                :auto-upload="false"
                                :limit="1"
                                :on-change="uploadLogo"
                                :show-file-list="false"
                                accept=".jpg,.jpeg,.png,.webp,.svg"
                            >
                                <el-button :loading="logoLoading" type="primary">
                                    {{ t('settings.uploadLogo') }}
                                </el-button>
                            </el-upload>

                            <el-button
                                v-if="logoPreview"
                                :loading="logoLoading"
                                plain
                                type="danger"
                                @click="deleteLogo"
                            >
                                {{ t('settings.deleteLogo') }}
                            </el-button>
                        </div>

                        <p class="mt-3 text-xs leading-5 text-gray-500">{{ t('settings.logoUploadHint') }}</p>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                        <div class="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ t('settings.favicon') }}</div>
                        <div class="mb-4 flex items-center gap-3">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-950">
                                <img
                                    :src="faviconPreview"
                                    alt=""
                                    class="max-h-8 max-w-8 object-contain"
                                />
                            </div>
                            <div class="min-w-0 text-xs leading-5 text-gray-500">
                                {{ t('settings.faviconUploadHint') }}
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <el-upload
                                ref="faviconUploadRef"
                                :auto-upload="false"
                                :limit="1"
                                :on-change="uploadFavicon"
                                :show-file-list="false"
                                accept=".ico,.png,.webp,.svg"
                            >
                                <el-button :loading="faviconLoading" type="primary">
                                    {{ t('settings.uploadFavicon') }}
                                </el-button>
                            </el-upload>

                            <el-button
                                v-if="hasCustomFavicon"
                                :loading="faviconLoading"
                                plain
                                type="danger"
                                @click="deleteFavicon"
                            >
                                {{ t('settings.deleteFavicon') }}
                            </el-button>
                        </div>
                    </div>
                </div>
            </PageCard>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { useI18n } from 'vue-i18n';
import PageCard from '../../../components/common/PageCard.vue';
import PageHeader from '../../../components/common/PageHeader.vue';
import { useSettingsStore } from '../../../stores/settings';

const { t } = useI18n();
const settingsStore = useSettingsStore();

const saving = ref(false);
const logoLoading = ref(false);
const faviconLoading = ref(false);
const errorMessage = ref('');
const validationErrors = ref({});
const logoUploadRef = ref(null);
const faviconUploadRef = ref(null);

const form = reactive({
    general: {
        app_name: '',
        app_description: '',
        default_locale: 'ru',
        timezone: '',
        admin_email: '',
        registration_enabled: false,
    },
    telegram: {
        bot_enabled: false,
        channel_enabled: false,
    },
});

const logoPreview = computed(() => settingsStore.logoUrl || settingsStore.adminSettings?.branding?.logo_url || '');
const hasCustomFavicon = computed(() => Boolean(settingsStore.adminSettings?.branding?.favicon_url || settingsStore.publicSettings?.favicon_url));
const faviconPreview = computed(() => settingsStore.faviconUrl);

function fillForm(settings) {
    form.general = {
        app_name: settings?.general?.app_name || 'Panel',
        app_description: settings?.general?.app_description || '',
        default_locale: settings?.general?.default_locale || 'ru',
        timezone: settings?.general?.timezone || '',
        admin_email: settings?.general?.admin_email || '',
        registration_enabled: Boolean(settings?.general?.registration_enabled),
    };

    form.telegram = {
        bot_enabled: Boolean(settings?.telegram?.bot_enabled),
        channel_enabled: Boolean(settings?.telegram?.channel_enabled),
    };
}

function fieldError(field) {
    const value = validationErrors.value?.[field];

    if (Array.isArray(value)) {
        return value[0] || '';
    }

    return typeof value === 'string' ? value : '';
}

function errorText(error, fallback) {
    return error?.response?.data?.message || error?.message || fallback;
}

async function loadSettings() {
    errorMessage.value = '';

    try {
        const settings = await settingsStore.fetchAdminSettings();
        fillForm(settings);
    } catch (error) {
        errorMessage.value = errorText(error, t('common.error'));
    }
}

async function saveSettings() {
    saving.value = true;
    validationErrors.value = {};

    try {
        const response = await settingsStore.updateAdminSettings({
            general: { ...form.general },
            telegram: { ...form.telegram },
        });

        fillForm(response.settings);
        ElMessage.success(response.message || t('settings.saved'));
    } catch (error) {
        validationErrors.value = error?.response?.data?.errors || {};
        ElMessage.error(errorText(error, t('common.error')));
    } finally {
        saving.value = false;
    }
}

async function uploadLogo(file) {
    const rawFile = file.raw || file;

    if (!isAllowedAsset(rawFile, ['jpg', 'jpeg', 'png', 'webp', 'svg'], ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'])) {
        ElMessage.error(t('settings.invalidLogoType'));
        logoUploadRef.value?.clearFiles();
        return;
    }

    if (rawFile.size > 2 * 1024 * 1024) {
        ElMessage.error(t('settings.logoTooLarge'));
        logoUploadRef.value?.clearFiles();
        return;
    }

    logoLoading.value = true;

    try {
        const response = await settingsStore.uploadLogo(rawFile);
        ElMessage.success(response.message || t('settings.logoUpdated'));
    } catch (error) {
        ElMessage.error(errorText(error, t('common.error')));
    } finally {
        logoLoading.value = false;
        logoUploadRef.value?.clearFiles();
    }
}

async function deleteLogo() {
    await ElMessageBox.confirm(t('settings.logoDeleteConfirm'), t('settings.deleteLogo'), {
        type: 'warning',
        confirmButtonText: t('common.delete'),
        cancelButtonText: t('common.cancel'),
    });

    logoLoading.value = true;

    try {
        const response = await settingsStore.deleteLogo();
        ElMessage.success(response.message || t('settings.logoDeleted'));
    } catch (error) {
        ElMessage.error(errorText(error, t('common.error')));
    } finally {
        logoLoading.value = false;
    }
}

async function uploadFavicon(file) {
    const rawFile = file.raw || file;

    if (!isAllowedAsset(rawFile, ['ico', 'png', 'webp', 'svg'], ['image/vnd.microsoft.icon', 'image/x-icon', 'image/png', 'image/webp', 'image/svg+xml'])) {
        ElMessage.error(t('settings.invalidFaviconType'));
        faviconUploadRef.value?.clearFiles();
        return;
    }

    if (rawFile.size > 2 * 1024 * 1024) {
        ElMessage.error(t('settings.faviconTooLarge'));
        faviconUploadRef.value?.clearFiles();
        return;
    }

    faviconLoading.value = true;

    try {
        const response = await settingsStore.uploadFavicon(rawFile);
        ElMessage.success(response.message || t('settings.faviconUpdated'));
    } catch (error) {
        ElMessage.error(errorText(error, t('common.error')));
    } finally {
        faviconLoading.value = false;
        faviconUploadRef.value?.clearFiles();
    }
}

async function deleteFavicon() {
    await ElMessageBox.confirm(t('settings.faviconDeleteConfirm'), t('settings.deleteFavicon'), {
        type: 'warning',
        confirmButtonText: t('common.delete'),
        cancelButtonText: t('common.cancel'),
    });

    faviconLoading.value = true;

    try {
        const response = await settingsStore.deleteFavicon();
        ElMessage.success(response.message || t('settings.faviconDeleted'));
    } catch (error) {
        ElMessage.error(errorText(error, t('common.error')));
    } finally {
        faviconLoading.value = false;
    }
}

function isAllowedAsset(file, extensions, mimeTypes) {
    const extension = file.name?.split('.').pop()?.toLowerCase() || '';

    return extensions.includes(extension) && (!file.type || mimeTypes.includes(file.type));
}

onMounted(loadSettings);
</script>
