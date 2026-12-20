<template>
    <div class="flex h-screen overflow-hidden bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <AdminSidebar class="hidden lg:flex" />

        <transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="layoutStore.mobileSidebarOpen"
                class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden"
                @click="layoutStore.closeMobileSidebar()"
            />
        </transition>

        <transition
            enter-active-class="transition duration-200"
            enter-from-class="-translate-x-full"
            enter-to-class="translate-x-0"
            leave-active-class="transition duration-200"
            leave-from-class="translate-x-0"
            leave-to-class="-translate-x-full"
        >
            <AdminSidebar v-if="layoutStore.mobileSidebarOpen" class="fixed inset-y-0 left-0 z-50 flex lg:hidden" mobile />
        </transition>

        <div class="flex h-full min-w-0 flex-1 flex-col">
            <AdminHeader />
            <AdminBreadcrumbs />

            <main class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6 lg:p-7">
                <router-view />
            </main>
        </div>
    </div>
</template>

<script setup>
import AdminBreadcrumbs from '../components/admin/AdminBreadcrumbs.vue';
import AdminHeader from '../components/admin/AdminHeader.vue';
import AdminSidebar from '../components/admin/AdminSidebar.vue';
import { useLayoutStore } from '../stores/layout';

const layoutStore = useLayoutStore();
</script>
