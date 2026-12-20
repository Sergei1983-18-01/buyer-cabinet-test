<template>
    <section class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <div class="mb-6">
            <div class="mb-4 flex items-center gap-3">
                <img
                    v-if="settingsStore.logoUrl"
                    :src="settingsStore.logoUrl"
                    alt=""
                    class="h-10 w-10 rounded object-contain"
                />
                <div
                    v-else
                    class="flex h-10 w-10 items-center justify-center rounded bg-blue-600 text-sm font-semibold text-white"
                >
                    {{ appInitial }}
                </div>
                <h1 class="text-2xl font-semibold text-gray-900">{{ settingsStore.appName }}</h1>
            </div>
            <p class="mt-2 text-sm text-gray-500">{{ t('auth.loginTitle') }}</p>
        </div>

        <el-form ref="formRef" :model="form" :rules="rules" label-position="top" @submit.prevent="submit">
            <el-form-item :label="t('auth.email')" prop="email">
                <el-input v-model="form.email" autocomplete="email" placeholder="admin@example.com" />
            </el-form-item>

            <el-form-item :label="t('auth.password')" prop="password">
                <el-input
                    v-model="form.password"
                    autocomplete="current-password"
                    show-password
                    type="password"
                />
            </el-form-item>

            <el-button class="mt-2 w-full" :loading="authStore.loading" native-type="submit" type="primary">
                {{ t('auth.signIn') }}
            </el-button>

            <div class="mt-4 flex flex-col gap-2 text-center text-sm">
                <router-link class="font-medium text-blue-600 hover:text-blue-700" to="/forgot-password">
                    {{ t('auth.forgotPassword') }}
                </router-link>
                <router-link
                    v-if="settingsStore.registrationEnabled"
                    class="font-medium text-blue-600 hover:text-blue-700"
                    to="/register"
                >
                    {{ t('auth.createAccount') }}
                </router-link>
            </div>
        </el-form>
    </section>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { ElMessage } from 'element-plus';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import { useSettingsStore } from '../../stores/settings';

const router = useRouter();
const authStore = useAuthStore();
const settingsStore = useSettingsStore();
const formRef = ref(null);
const { t } = useI18n();
const appInitial = computed(() => settingsStore.appName.charAt(0).toUpperCase());

const form = reactive({
    email: '',
    password: '',
});

const rules = computed(() => ({
    email: [
        { required: true, message: t('validation.emailRequired'), trigger: 'blur' },
        { type: 'email', message: t('validation.emailValid'), trigger: 'blur' },
    ],
    password: [{ required: true, message: t('validation.passwordRequired'), trigger: 'blur' }],
}));

async function submit() {
    await formRef.value.validate();

    try {
        await authStore.login(form);
        await router.push(authStore.hasPermission('admin.access') ? '/admin/dashboard' : '/403');
    } catch (error) {
        ElMessage.error(error.response?.data?.message || t('auth.loginError'));
    }
}
</script>
