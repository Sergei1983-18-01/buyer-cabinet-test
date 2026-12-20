<template>
    <el-dropdown popper-class="profile-dropdown-popper" trigger="click" @command="handleCommand">
        <button class="flex h-10 items-center gap-3 rounded-full px-2 py-1 text-left transition hover:bg-slate-100 dark:hover:bg-slate-800" type="button">
            <span class="hidden text-right sm:block">
                <span class="block text-sm font-medium text-slate-900 dark:text-slate-100">{{ authStore.userName }}</span>
                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ authStore.user?.email }}</span>
            </span>
            <span class="h-9 w-9 overflow-hidden rounded-full bg-blue-600">
                <img v-if="avatarUrl" class="h-full w-full object-cover" :src="avatarUrl" alt="" />
                <span v-else class="flex h-full w-full items-center justify-center text-sm font-semibold text-white">
                    {{ initials }}
                </span>
            </span>
        </button>

        <template #dropdown>
            <el-dropdown-menu class="profile-dropdown-menu">
                <div class="px-4 pb-3 pt-4">
                    <div class="truncate text-sm font-semibold text-slate-950 dark:text-slate-100">{{ authStore.userName }}</div>
                    <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">{{ authStore.user?.email }}</div>
                    <div v-if="authStore.userRoles.length" class="mt-3 flex flex-wrap gap-1.5">
                        <el-tag v-for="role in authStore.userRoles" :key="role" effect="plain" size="small">
                            {{ role }}
                        </el-tag>
                    </div>
                </div>
                <div class="border-t border-slate-100 py-1.5 dark:border-slate-800">
                    <el-dropdown-item command="profile">{{ t('common.profile') }}</el-dropdown-item>
                    <el-dropdown-item command="logout">{{ t('common.logout') }}</el-dropdown-item>
                </div>
            </el-dropdown-menu>
        </template>
    </el-dropdown>
</template>

<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';

const router = useRouter();
const authStore = useAuthStore();
const { t } = useI18n();

const initials = computed(() => authStore.userName.slice(0, 1).toUpperCase());
const avatarUrl = computed(() => {
    const url = authStore.user?.avatar_url;

    if (!url) {
        return '';
    }

    const version = authStore.user?.updated_at || Date.now();

    return `${url}?v=${encodeURIComponent(version)}`;
});

async function handleCommand(command) {
    if (command === 'profile') {
        await router.push('/admin/profile');
    }

    if (command === 'logout') {
        await authStore.logout();
        await router.push('/login');
    }
}
</script>

<style scoped>
:global(.profile-dropdown-popper) {
    border: 1px solid rgb(226 232 240);
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 18px 45px rgb(15 23 42 / 14%);
}

:global(.dark .profile-dropdown-popper) {
    border-color: rgb(51 65 85);
    background: rgb(15 23 42);
    box-shadow: 0 18px 45px rgb(0 0 0 / 34%);
}

:global(.profile-dropdown-popper .el-popper__arrow::before) {
    border-color: rgb(226 232 240);
    background: #fff;
}

:global(.dark .profile-dropdown-popper .el-popper__arrow::before) {
    border-color: rgb(51 65 85);
    background: rgb(15 23 42);
}

:global(.profile-dropdown-popper .profile-dropdown-menu) {
    width: 296px;
    padding: 0;
    border: 0;
    background: #fff;
}

:global(.dark .profile-dropdown-popper .profile-dropdown-menu) {
    background: rgb(15 23 42);
}

:global(.profile-dropdown-popper .profile-dropdown-menu .el-dropdown-menu__item) {
    margin: 0 8px;
    border-radius: 10px;
    color: rgb(51 65 85);
    font-size: 14px;
    line-height: 36px;
}

:global(.profile-dropdown-popper .profile-dropdown-menu .el-dropdown-menu__item:hover),
:global(.profile-dropdown-popper .profile-dropdown-menu .el-dropdown-menu__item:focus) {
    background: rgb(241 245 249);
    color: rgb(15 23 42);
}

:global(.dark .profile-dropdown-popper .profile-dropdown-menu .el-dropdown-menu__item) {
    color: rgb(203 213 225);
}

:global(.dark .profile-dropdown-popper .profile-dropdown-menu .el-dropdown-menu__item:hover),
:global(.dark .profile-dropdown-popper .profile-dropdown-menu .el-dropdown-menu__item:focus) {
    background: rgb(30 41 59);
    color: rgb(248 250 252);
}
</style>
