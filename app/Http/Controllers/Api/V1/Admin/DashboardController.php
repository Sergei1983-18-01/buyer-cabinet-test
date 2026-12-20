<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $canViewUsers = $user->hasPermissionTo('users.view');
        $canViewRoles = $user->hasPermissionTo('roles.view');
        $canViewSettings = $user->hasPermissionTo('settings.view');
        $canViewAuditLogs = $user->hasPermissionTo('audit_logs.view');

        return response()->json([
            'stats' => [
                'users_total' => $canViewUsers ? User::query()->count() : null,
                'users_active' => $canViewUsers ? User::query()->where('is_active', true)->count() : null,
                'users_inactive' => $canViewUsers ? User::query()->where('is_active', false)->count() : null,
                'roles_total' => $canViewRoles ? Role::query()->count() : null,
                'audit_logs_today' => $canViewAuditLogs
                    ? AuditLog::query()->whereDate('created_at', today())->count()
                    : null,
            ],
            'recent_audit_logs' => $canViewAuditLogs ? $this->recentAuditLogs() : [],
            'quick_links' => $this->quickLinks($canViewUsers, $canViewRoles, $canViewSettings, $canViewAuditLogs),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentAuditLogs(): array
    {
        return AuditLog::query()
            ->with('user')
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                ] : null,
                'created_at' => $log->created_at,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function quickLinks(
        bool $canViewUsers,
        bool $canViewRoles,
        bool $canViewSettings,
        bool $canViewAuditLogs,
    ): array {
        return collect([
            $canViewUsers ? ['key' => 'users', 'route' => '/admin/users', 'permission' => 'users.view'] : null,
            $canViewRoles ? ['key' => 'roles', 'route' => '/admin/roles', 'permission' => 'roles.view'] : null,
            $canViewSettings ? ['key' => 'settings', 'route' => '/admin/settings', 'permission' => 'settings.view'] : null,
            $canViewAuditLogs ? ['key' => 'audit_logs', 'route' => '/admin/audit-logs', 'permission' => 'audit_logs.view'] : null,
        ])
            ->filter()
            ->values()
            ->all();
    }
}
