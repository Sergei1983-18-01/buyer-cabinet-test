<template>
    <main class="flex min-h-screen items-center justify-center bg-gray-50 px-4 py-10">
        <section class="w-full max-w-lg rounded-lg border border-gray-200 bg-white p-8 text-center shadow-sm">
            <div class="text-5xl font-semibold text-gray-900">403</div>
            <h1 class="mt-4 text-2xl font-semibold text-gray-900">{{ t('errors.forbidden.title') }}</h1>
            <p class="mt-2 text-sm text-gray-500">{{ t('errors.forbidden.description') }}</p>
            <el-button class="mt-6" type="primary" @click="router.push('/admin/dashboard')">
                {{ t('errors.backToDashboard') }}
            </el-button>
        </section>
    </main>
</template>

<script setup>
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';

const { t } = useI18n();
const router = useRouter();
</script>
