<template>
    <div class="space-y-5">
        <PageHeader :description="t('telegram.description')" :title="t('telegram.title')" />

        <el-alert
            v-if="errorMessage"
            :closable="false"
            :title="errorMessage"
            class="rounded-md"
            show-icon
            type="error"
        />

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_380px]">
            <div class="space-y-5">
                <PageCard>
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-950 dark:text-slate-100">{{ t('telegram.bot') }}</h2>
                        <el-tag v-if="form.bot_token_exists" type="success">{{ t('telegram.tokenSaved') }}</el-tag>
                    </div>

                    <el-form label-position="top">
                        <el-form-item :label="t('telegram.botEnabled')">
                            <el-switch
                                v-model="form.bot_enabled"
                                :active-text="t('common.enabled')"
                                :inactive-text="t('common.disabled')"
                            />
                        </el-form-item>

                        <el-form-item :error="fieldError('bot_token')" :label="t('telegram.botToken')">
                            <el-input
                                v-model="form.bot_token"
                                :placeholder="settings?.bot_token || ''"
                                show-password
                                type="password"
                            />
                        </el-form-item>

                        <el-form-item :label="t('telegram.botUsername')">
                            <el-input :model-value="form.bot_username || t('common.notSpecified')" readonly />
                        </el-form-item>

                        <div class="flex flex-wrap gap-2">
                            <el-button :loading="saving" type="primary" @click="saveSettings">
                                {{ t('common.save') }}
                            </el-button>
                            <el-button :loading="testing" @click="testBotConnection">
                                {{ t('telegram.testBot') }}
                            </el-button>
                        </div>
                    </el-form>
                </PageCard>

                <PageCard>
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-950 dark:text-slate-100">{{ t('telegram.webhook') }}</h2>
                        <el-tag :type="form.webhook_secret_token_exists ? 'success' : 'info'">
                            {{ form.webhook_secret_token_exists ? t('telegram.secretExists') : t('telegram.secretMissing') }}
                        </el-tag>
                    </div>

                    <el-form label-position="top">
                        <el-form-item :error="fieldError('webhook_base_url')" :label="t('telegram.webhookBaseUrl')">
                            <el-input v-model="form.webhook_base_url" placeholder="https://xxxx.trycloudflare.com" />
                        </el-form-item>

                        <el-form-item :error="fieldError('webhook_path')" :label="t('telegram.webhookPath')">
                            <el-input v-model="form.webhook_path" placeholder="/api/v1/telegram/webhook" />
                        </el-form-item>

                        <el-form-item :label="t('telegram.webhookUrlPreview')">
                            <el-input :model-value="webhookUrlPreview || t('common.notSpecified')" readonly />
                        </el-form-item>

                        <el-form-item :label="t('telegram.secretToken')">
                            <el-switch v-model="form.regenerate_secret_token" :active-text="t('telegram.regenerateSecret')" />
                        </el-form-item>

                        <div class="flex flex-wrap gap-2">
                            <el-button :loading="saving" type="primary" @click="saveSettings">
                                {{ t('telegram.saveSettings') }}
                            </el-button>
                            <el-button :loading="settingWebhook" type="success" @click="setTelegramWebhook">
                                {{ t('telegram.setWebhook') }}
                            </el-button>
                            <el-button :loading="deletingWebhook" type="danger" plain @click="deleteTelegramWebhook">
                                {{ t('telegram.deleteWebhook') }}
                            </el-button>
                            <el-button :loading="loadingInfo" @click="loadWebhookInfo">
                                {{ t('telegram.getWebhookInfo') }}
                            </el-button>
                        </div>

                        <el-checkbox v-model="form.drop_pending_updates" class="mt-3">
                            {{ t('telegram.dropPendingUpdates') }}
                        </el-checkbox>
                    </el-form>
                </PageCard>
            </div>

            <div class="space-y-5">
                <PageCard>
                    <h2 class="mb-4 text-base font-semibold text-slate-950 dark:text-slate-100">{{ t('telegram.webhookInfo') }}</h2>

                    <dl class="space-y-3 text-sm">
                        <div v-for="item in webhookInfoRows" :key="item.label" class="grid gap-1">
                            <dt class="font-medium text-slate-500 dark:text-slate-400">{{ item.label }}</dt>
                            <dd class="break-words text-slate-900 dark:text-slate-100">{{ item.value }}</dd>
                        </div>
                    </dl>

                    <el-collapse v-if="webhookInfoJson" class="mt-4">
                        <el-collapse-item title="JSON" name="json">
                            <pre class="max-h-80 overflow-auto rounded-md bg-slate-950 p-3 text-xs leading-5 text-slate-100">{{ webhookInfoJson }}</pre>
                        </el-collapse-item>
                    </el-collapse>
                </PageCard>

                <PageCard>
                    <h2 class="mb-2 text-base font-semibold text-slate-950 dark:text-slate-100">{{ t('telegram.localTunnel') }}</h2>
                    <p class="mb-3 text-sm leading-6 text-slate-500 dark:text-slate-400">{{ t('telegram.localTunnelDescription') }}</p>
                    <div class="space-y-2">
                        <pre class="overflow-auto rounded-md bg-slate-950 p-3 text-xs leading-5 text-slate-100">cloudflared tunnel --url http://127.0.0.1:8000</pre>
                        <pre class="overflow-auto rounded-md bg-slate-950 p-3 text-xs leading-5 text-slate-100">cloudflared tunnel --url http://127.0.0.1:8000</pre>
                    </div>
                </PageCard>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { useI18n } from 'vue-i18n';
import PageCard from '../../../components/common/PageCard.vue';
import PageHeader from '../../../components/common/PageHeader.vue';
import * as telegramService from '../../../services/telegramService';

const { t } = useI18n();

const settings = ref(null);
const saving = ref(false);
const testing = ref(false);
const settingWebhook = ref(false);
const deletingWebhook = ref(false);
const loadingInfo = ref(false);
const errorMessage = ref('');
const validationErrors = ref({});

const form = reactive({
    bot_enabled: false,
    bot_token: '',
    bot_token_exists: false,
    bot_username: '',
    webhook_base_url: '',
    webhook_path: '/api/v1/telegram/webhook',
    webhook_secret_token_exists: false,
    regenerate_secret_token: false,
    drop_pending_updates: false,
});

const webhookUrlPreview = computed(() => {
    if (!form.webhook_base_url) {
        return '';
    }

    return `${form.webhook_base_url.replace(/\/+$/, '')}/${(form.webhook_path || '').replace(/^\/+/, '')}`;
});

const webhookInfo = computed(() => settings.value?.webhook_last_info || null);
const webhookInfoJson = computed(() => (webhookInfo.value ? JSON.stringify(webhookInfo.value, null, 2) : ''));
const webhookInfoRows = computed(() => {
    const info = webhookInfo.value || {};

    return [
        { label: 'url', value: info.url || t('common.notSpecified') },
        { label: 'has_custom_certificate', value: booleanText(info.has_custom_certificate) },
        { label: 'pending_update_count', value: info.pending_update_count ?? t('common.notSpecified') },
        { label: 'last_error_date', value: info.last_error_date || t('common.notSpecified') },
        { label: 'last_error_message', value: info.last_error_message || t('common.notSpecified') },
        { label: 'max_connections', value: info.max_connections ?? t('common.notSpecified') },
        { label: 'allowed_updates', value: Array.isArray(info.allowed_updates) ? info.allowed_updates.join(', ') : t('common.notSpecified') },
    ];
});

function fillForm(payload) {
    settings.value = payload || {};
    form.bot_enabled = Boolean(payload?.bot_enabled);
    form.bot_token = '';
    form.bot_token_exists = Boolean(payload?.bot_token_exists);
    form.bot_username = payload?.bot_username || '';
    form.webhook_base_url = payload?.webhook_base_url || '';
    form.webhook_path = payload?.webhook_path || '/api/v1/telegram/webhook';
    form.webhook_secret_token_exists = Boolean(payload?.webhook_secret_token_exists);
    form.regenerate_secret_token = false;
}

function booleanText(value) {
    if (value === true) {
        return t('common.yes');
    }

    if (value === false) {
        return t('common.no');
    }

    return t('common.notSpecified');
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
        const { data } = await telegramService.getSettings();
        fillForm(data.settings);
    } catch (error) {
        errorMessage.value = errorText(error, t('common.error'));
    }
}

async function saveSettings() {
    saving.value = true;
    validationErrors.value = {};

    try {
        const payload = {
            bot_enabled: form.bot_enabled,
            bot_token: form.bot_token || null,
            webhook_base_url: form.webhook_base_url || null,
            webhook_path: form.webhook_path || null,
            regenerate_secret_token: form.regenerate_secret_token,
        };
        const { data } = await telegramService.updateSettings(payload);

        fillForm(data.settings);
        ElMessage.success(data.message || t('telegram.messages.settingsUpdated'));
    } catch (error) {
        validationErrors.value = error?.response?.data?.errors || {};
        ElMessage.error(errorText(error, t('common.error')));
    } finally {
        saving.value = false;
    }
}

async function testBotConnection() {
    testing.value = true;

    try {
        const { data } = await telegramService.testBot();
        fillForm(data.settings);
        ElMessage.success(data.message || t('telegram.messages.botTestSuccess'));
    } catch (error) {
        ElMessage.error(errorText(error, t('common.error')));
    } finally {
        testing.value = false;
    }
}

async function setTelegramWebhook() {
    settingWebhook.value = true;

    try {
        const { data } = await telegramService.setWebhook();
        fillForm(data.settings);
        ElMessage.success(data.message || t('telegram.messages.webhookSet'));
    } catch (error) {
        ElMessage.error(errorText(error, t('common.error')));
    } finally {
        settingWebhook.value = false;
    }
}

async function deleteTelegramWebhook() {
    await ElMessageBox.confirm(t('telegram.messages.deleteConfirm'), t('telegram.deleteWebhook'), {
        type: 'warning',
        confirmButtonText: t('telegram.deleteWebhook'),
        cancelButtonText: t('common.cancel'),
    });

    deletingWebhook.value = true;

    try {
        const { data } = await telegramService.deleteWebhook({
            drop_pending_updates: form.drop_pending_updates,
        });
        fillForm(data.settings);
        ElMessage.success(data.message || t('telegram.messages.webhookDeleted'));
    } catch (error) {
        ElMessage.error(errorText(error, t('common.error')));
    } finally {
        deletingWebhook.value = false;
    }
}

async function loadWebhookInfo() {
    loadingInfo.value = true;

    try {
        const { data } = await telegramService.getWebhookInfo();
        fillForm(data.settings);
        ElMessage.success(data.message || t('telegram.messages.webhookInfoLoaded'));
    } catch (error) {
        ElMessage.error(errorText(error, t('common.error')));
    } finally {
        loadingInfo.value = false;
    }
}

onMounted(loadSettings);
</script>
