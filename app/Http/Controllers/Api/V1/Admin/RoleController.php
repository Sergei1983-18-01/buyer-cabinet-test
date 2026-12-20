<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreRoleRequest;
use App\Http\Requests\Api\V1\Admin\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;

class RoleController extends Controller
{
    private const SYSTEM_ROLES = ['admin', 'manager', 'user'];

    private const CRITICAL_ADMIN_PERMISSIONS = ['admin.access', 'roles.view', 'roles.update'];

    public function index(): JsonResponse
    {
        $modelHasRolesTable = config('permission.table_names.model_has_roles');
        $rolesTable = (new Role)->getTable();

        $rolesQuery = Role::query()
            ->with('permissions')
            ->select($rolesTable.'.*')
            ->selectSub(function ($query) use ($modelHasRolesTable, $rolesTable): void {
                $query->from($modelHasRolesTable)
                    ->selectRaw('count(*)')
                    ->whereColumn($modelHasRolesTable.'.role_id', $rolesTable.'.id');
            }, 'users_count');

        if (DB::connection()->getDriverName() === 'mysql') {
            $rolesQuery
                ->orderByRaw("FIELD(name, 'admin', 'manager', 'user') = 0")
                ->orderByRaw("FIELD(name, 'admin', 'manager', 'user')");
        } else {
            $rolesQuery
                ->orderByRaw("CASE WHEN name NOT IN ('admin', 'manager', 'user') THEN 0 ELSE 1 END")
                ->orderByRaw("CASE name WHEN 'admin' THEN 1 WHEN 'manager' THEN 2 WHEN 'user' THEN 3 ELSE 4 END");
        }

        $roles = $rolesQuery
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => (new RoleResource($role))->resolve())
            ->values();

        return response()->json($roles);
    }

    public function permissions(): JsonResponse
    {
        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $permission): string => Str::before($permission->name, '.'))
            ->map(fn (Collection $items): array => $items
                ->map(fn (Permission $permission): array => [
                    'name' => $permission->name,
                    'label' => Str::of(Str::after($permission->name, '.'))->replace('_', ' ')->headline()->toString(),
                ])
                ->values()
                ->all());

        return response()->json([
            'permissions' => $permissions,
        ]);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = Role::create([
            'name' => $request->string('name')->toString(),
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($request->input('permissions', []));
        $role->setAttribute('users_count', $this->getRoleUsersCount($role->id));

        app(AuditLogger::class)->log('roles.created', $role, [
            'name' => $role->name,
            'permissions' => $request->input('permissions', []),
        ], "Role {$role->name} created");

        return response()->json([
            'message' => __('api.roles.created'),
            'role' => new RoleResource($role->load('permissions')),
        ], Response::HTTP_CREATED);
    }

    public function show(Role $role): JsonResponse
    {
        $role->setAttribute('users_count', $this->getRoleUsersCount($role->id));

        return response()->json([
            'role' => new RoleResource($role->load('permissions')),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $validated = $request->validated();

        if ($this->isSystemRole($role) && isset($validated['name']) && $validated['name'] !== $role->name) {
            return $this->error(__('api.roles.cannot_rename_system'), Response::HTTP_FORBIDDEN);
        }

        if ($role->name === 'admin' && array_key_exists('permissions', $validated)) {
            $permissions = $validated['permissions'] ?? [];

            if (array_diff(self::CRITICAL_ADMIN_PERMISSIONS, $permissions) !== []) {
                return $this->error(__('api.roles.admin_must_keep_access'), Response::HTTP_FORBIDDEN);
            }
        }

        if (isset($validated['name'])) {
            $role->name = $validated['name'];
            $role->save();
        }

        if (array_key_exists('permissions', $validated)) {
            $role->syncPermissions($validated['permissions'] ?? []);
        }

        $role->setAttribute('users_count', $this->getRoleUsersCount($role->id));

        app(AuditLogger::class)->log('roles.updated', $role, [
            'name' => $role->name,
            'permissions' => $validated['permissions'] ?? null,
        ], "Role {$role->name} updated");

        return response()->json([
            'message' => __('api.roles.updated'),
            'role' => new RoleResource($role->load('permissions')),
        ]);
    }

    public function destroy(Role $role): JsonResponse
    {
        if ($this->isSystemRole($role)) {
            return $this->error(__('api.roles.cannot_delete_system'), Response::HTTP_FORBIDDEN);
        }

        if ($this->getRoleUsersCount($role->id) > 0) {
            return $this->error(__('api.roles.cannot_delete_assigned'), Response::HTTP_FORBIDDEN);
        }

        $properties = [
            'name' => $role->name,
            'permissions' => $role->permissions()->pluck('name')->values(),
        ];

        $role->delete();

        app(AuditLogger::class)->log('roles.deleted', $role, $properties, "Role {$properties['name']} deleted");

        return response()->json([
            'message' => __('api.roles.deleted'),
        ]);
    }

    private function isSystemRole(Role $role): bool
    {
        return in_array($role->name, self::SYSTEM_ROLES, true);
    }

    private function getRoleUsersCount(int $roleId): int
    {
        return DB::table(config('permission.table_names.model_has_roles'))
            ->where('role_id', $roleId)
            ->count();
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json([
            'message' => $message,
        ], $status);
    }
}
