<template>
    <section class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-6 text-center shadow-sm">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-2xl font-semibold text-emerald-600">
            ✓
        </div>

        <h1 class="mt-5 text-2xl font-semibold text-gray-900">{{ t('auth.registrationSuccessTitle') }}</h1>
        <p class="mt-3 text-sm leading-6 text-gray-500">
            {{ t('auth.registrationSuccessDescription') }}
        </p>
        <p class="mt-2 text-sm leading-6 text-gray-500">
            {{ t('auth.contactAdministrator') }}
        </p>

        <div class="mt-6">
            <el-button v-if="authStore.isAuthenticated" :loading="authStore.loading" type="primary" @click="logout">
                {{ t('common.logout') }}
            </el-button>
            <el-button v-else type="primary" @click="router.push('/login')">
                {{ t('auth.signIn') }}
            </el-button>
        </div>
    </section>
</template>

<script setup>
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';

const { t } = useI18n();
const router = useRouter();
const authStore = useAuthStore();

async function logout() {
    await authStore.logout();
    await router.push('/login');
}
</script>
