import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import AuthLayout from '../layouts/AuthLayout.vue';
import AdminLayout from '../layouts/AdminLayout.vue';
import LoginPage from '../pages/auth/LoginPage.vue';
import ForgotPasswordPage from '../pages/auth/ForgotPasswordPage.vue';
import RegistrationSuccessPage from '../pages/auth/RegistrationSuccessPage.vue';
import RegisterPage from '../pages/auth/RegisterPage.vue';
import ResetPasswordPage from '../pages/auth/ResetPasswordPage.vue';
import AuditLogsPage from '../pages/admin/audit-logs/AuditLogsPage.vue';
import DashboardPage from '../pages/admin/DashboardPage.vue';
import ProfilePage from '../pages/admin/profile/ProfilePage.vue';
import RolesPage from '../pages/admin/roles/RolesPage.vue';
import SettingsPage from '../pages/admin/settings/SettingsPage.vue';
import TelegramSettingsPage from '../pages/admin/telegram/TelegramSettingsPage.vue';
import UsersPage from '../pages/admin/users/UsersPage.vue';
import ForbiddenPage from '../pages/errors/ForbiddenPage.vue';
import NotFoundPage from '../pages/errors/NotFoundPage.vue';

const routes = [
    {
        path: '/buyer',
        name: 'buyer',
        component: () => import('../pages/buyer/BuyerPage.vue'),
    },
    {
        path: '/login',
        component: AuthLayout,
        meta: { guest: true },
        children: [
            {
                path: '',
                name: 'login',
                component: LoginPage,
                meta: { guest: true, titleKey: 'auth.signIn' },
            },
        ],
    },
    {
        path: '/register',
        component: AuthLayout,
        meta: { guest: true },
        children: [
            {
                path: '',
                name: 'register',
                component: RegisterPage,
                meta: { guest: true, titleKey: 'auth.register' },
            },
        ],
    },
    {
        path: '/forgot-password',
        component: AuthLayout,
        meta: { guest: true },
        children: [
            {
                path: '',
                name: 'forgot-password',
                component: ForgotPasswordPage,
                meta: { guest: true, titleKey: 'auth.forgotPassword' },
            },
        ],
    },
    {
        path: '/reset-password',
        component: AuthLayout,
        meta: { guest: true },
        children: [
            {
                path: '',
                name: 'reset-password',
                component: ResetPasswordPage,
                meta: { guest: true, titleKey: 'auth.resetPassword' },
            },
        ],
    },
    {
        path: '/registration-success',
        component: AuthLayout,
        children: [
            {
                path: '',
                name: 'registration-success',
                component: RegistrationSuccessPage,
                meta: { titleKey: 'auth.registrationSuccessTitle' },
            },
        ],
    },
    {
        path: '/admin',
        component: AdminLayout,
        meta: { requiresAuth: true },
        children: [
            {
                path: '',
                redirect: '/admin/dashboard',
            },
            {
                path: 'dashboard',
                name: 'admin.dashboard',
                component: DashboardPage,
                meta: {
                    requiresAuth: true,
                    permission: 'admin.access',
                    titleKey: 'dashboard.title',
                    breadcrumbs: ['layout.home', 'dashboard.title'],
                },
            },
            {
                path: 'orders/:number',
                name: 'admin.order',
                component: () => import('../pages/admin/OrderPage.vue'),
                props: true,
                meta: {
                    requiresAuth: true,
                    permission: 'orders.view',
                    titleKey: 'common.order',
                    breadcrumbs: ['layout.home', 'common.order'],
                },
            },
            {
                path: 'users',
                name: 'admin.users',
                component: UsersPage,
                meta: {
                    requiresAuth: true,
                    permission: 'users.view',
                    titleKey: 'users.title',
                    breadcrumbs: ['layout.home', 'users.title'],
                },
            },
            {
                path: 'roles',
                name: 'admin.roles',
                component: RolesPage,
                meta: {
                    requiresAuth: true,
                    permission: 'roles.view',
                    titleKey: 'roles.title',
                    breadcrumbs: ['layout.home', 'roles.title'],
                },
            },
            {
                path: 'profile',
                name: 'admin.profile',
                component: ProfilePage,
                meta: {
                    requiresAuth: true,
                    permission: 'admin.access',
                    titleKey: 'profile.title',
                    breadcrumbs: ['layout.home', 'profile.title'],
                },
            },
            {
                path: 'settings',
                name: 'admin.settings',
                component: SettingsPage,
                meta: {
                    requiresAuth: true,
                    permission: 'settings.view',
                    titleKey: 'settings.title',
                    breadcrumbs: ['layout.home', 'settings.title'],
                },
            },
            {
                path: 'telegram',
                name: 'admin.telegram',
                component: TelegramSettingsPage,
                meta: {
                    requiresAuth: true,
                    permission: 'telegram.view',
                    titleKey: 'telegram.title',
                    breadcrumbs: ['layout.home', 'telegram.title'],
                },
            },
            {
                path: 'audit-logs',
                name: 'admin.audit-logs',
                component: AuditLogsPage,
                meta: {
                    requiresAuth: true,
                    permission: 'audit_logs.view',
                    titleKey: 'auditLogs.title',
                    breadcrumbs: ['layout.home', 'auditLogs.title'],
                },
            },
        ],
    },
    {
        path: '/',
        redirect: '/buyer',
    },
    {
        path: '/403',
        name: 'forbidden',
        component: ForbiddenPage,
    },
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: NotFoundPage,
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    const authStore = useAuthStore();

    if (to.meta.requiresAuth) {
        if (!authStore.token) {
            return { name: 'login' };
        }

        if (!authStore.user) {
            try {
                await authStore.fetchMe();
            } catch {
                return { name: 'login' };
            }
        }

        if (to.path.startsWith('/admin') && !authStore.hasPermission('admin.access')) {
            return { name: 'forbidden' };
        }

        if (to.meta.permission && !authStore.hasPermission(to.meta.permission)) {
            return { name: 'forbidden' };
        }

        if (to.meta.permissions && !authStore.hasAnyPermission(to.meta.permissions)) {
            return { name: 'forbidden' };
        }
    }

    if (to.meta.guest && authStore.token) {
        if (!authStore.user) {
            try {
                await authStore.fetchMe();
            } catch {
                return true;
            }
        }

        if (!authStore.hasPermission('admin.access')) {
            return { name: 'registration-success' };
        }

        return { name: 'admin.dashboard' };
    }

    return true;
});

export default router;
