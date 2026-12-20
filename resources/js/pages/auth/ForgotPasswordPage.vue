<template>
    <section class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900">{{ t('auth.forgotPasswordTitle') }}</h1>
            <p class="mt-2 text-sm text-gray-500">{{ t('auth.resetLinkSent') }}</p>
        </div>

        <el-alert v-if="message" :closable="false" class="mb-4" show-icon type="success">
            {{ message }}
        </el-alert>

        <el-form ref="formRef" :model="form" :rules="rules" label-position="top" @submit.prevent="submit">
            <el-form-item :label="t('auth.email')" prop="email">
                <el-input v-model="form.email" autocomplete="email" />
            </el-form-item>

            <el-button class="mt-2 w-full" :loading="loading" native-type="submit" type="primary">
                {{ t('auth.sendResetLink') }}
            </el-button>
        </el-form>

        <div class="mt-4 text-center text-sm">
            <router-link class="font-medium text-blue-600 hover:text-blue-700" to="/login">{{ t('auth.backToLogin') }}</router-link>
        </div>
    </section>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { ElMessage } from 'element-plus';
import { useI18n } from 'vue-i18n';
import * as authService from '../../services/authService';

const { t } = useI18n();
const formRef = ref(null);
const loading = ref(false);
const message = ref('');
const form = reactive({ email: '' });
const rules = computed(() => ({
    email: [
        { required: true, message: t('validation.emailRequired'), trigger: 'blur' },
        { type: 'email', message: t('validation.emailValid'), trigger: 'blur' },
    ],
}));

async function submit() {
    await formRef.value.validate();
    loading.value = true;
    message.value = '';

    try {
        const { data } = await authService.forgotPassword(form);
        message.value = data.message || t('auth.resetLinkSent');
    } catch (error) {
        ElMessage.error(error.response?.data?.message || t('common.error'));
    } finally {
        loading.value = false;
    }
}
</script>
