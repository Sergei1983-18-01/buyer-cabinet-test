<template>
    <section class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900">{{ t('auth.registerTitle') }}</h1>
            <p class="mt-2 text-sm text-gray-500">{{ settingsStore.appName }}</p>
        </div>

        <el-alert v-if="!settingsStore.registrationEnabled" :closable="false" class="mb-4" show-icon type="warning">
            {{ t('auth.registrationDisabled') }}
        </el-alert>

        <el-form ref="formRef" :model="form" :rules="rules" label-position="top" @submit.prevent="submit">
            <el-form-item :label="t('auth.name')" prop="name">
                <el-input v-model="form.name" autocomplete="name" />
            </el-form-item>
            <el-form-item :label="t('auth.email')" prop="email">
                <el-input v-model="form.email" autocomplete="email" />
            </el-form-item>
            <el-form-item :label="t('auth.password')" prop="password">
                <el-input v-model="form.password" autocomplete="new-password" show-password type="password" />
            </el-form-item>
            <el-form-item :label="t('auth.confirmPassword')" prop="password_confirmation">
                <el-input v-model="form.password_confirmation" autocomplete="new-password" show-password type="password" />
            </el-form-item>

            <el-button class="mt-2 w-full" :disabled="!settingsStore.registrationEnabled" :loading="authStore.loading" native-type="submit" type="primary">
                {{ t('auth.register') }}
            </el-button>
        </el-form>

        <div class="mt-4 text-center text-sm text-gray-500">
            {{ t('auth.alreadyHaveAccount') }}
            <router-link class="font-medium text-blue-600 hover:text-blue-700" to="/login">{{ t('auth.signIn') }}</router-link>
        </div>
    </section>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { ElMessage } from 'element-plus';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import { useSettingsStore } from '../../stores/settings';

const { t } = useI18n();
const router = useRouter();
const authStore = useAuthStore();
const settingsStore = useSettingsStore();
const formRef = ref(null);
const form = reactive({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});
const rules = computed(() => ({
    name: [{ required: true, message: t('validation.nameRequired'), trigger: 'blur' }],
    email: [
        { required: true, message: t('validation.emailRequired'), trigger: 'blur' },
        { type: 'email', message: t('validation.emailValid'), trigger: 'blur' },
    ],
    password: [{ required: true, message: t('validation.passwordRequired'), trigger: 'blur' }],
    password_confirmation: [{ required: true, message: t('validation.passwordRequired'), trigger: 'blur' }],
}));

async function submit() {
    if (!settingsStore.registrationEnabled) {
        return;
    }

    await formRef.value.validate();

    try {
        await authStore.register(form);
        await router.push(authStore.hasPermission('admin.access') ? '/admin/dashboard' : '/registration-success');
    } catch (error) {
        ElMessage.error(error.response?.data?.message || t('common.error'));
    }
}
</script>
