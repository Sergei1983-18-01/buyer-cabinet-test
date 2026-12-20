<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreUserRequest;
use App\Http\Requests\Api\V1\Admin\UpdateUserPasswordRequest;
use App\Http\Requests\Api\V1\Admin\UpdateUserRequest;
use App\Http\Requests\Api\V1\Admin\UpdateUserStatusRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->with('roles');

        $query->when($request->filled('search'), function ($query) use ($request): void {
            $search = $request->string('search')->toString();

            $query->where(function ($query) use ($search): void {
                foreach ([
                    'name',
                    'first_name',
                    'last_name',
                    'middle_name',
                    'email',
                    'phone',
                    'telegram_id',
                    'telegram_username',
                    'telegram_channel_username',
                    'telegram_channel_title',
                ] as $column) {
                    $query->orWhere($column, 'like', "%{$search}%");
                }
            });
        });

        $query->when($request->filled('role'), fn ($query) => $query->role($request->string('role')->toString()));
        $query->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')));
        $query->when($request->filled('gender'), fn ($query) => $query->where('gender', $request->string('gender')->toString()));
        $query->when($request->filled('locale'), fn ($query) => $query->where('locale', $request->string('locale')->toString()));

        if ($request->filled('telegram_bot_connected')) {
            $request->boolean('telegram_bot_connected')
                ? $query->whereNotNull('telegram_bot_connected_at')
                : $query->whereNull('telegram_bot_connected_at');
        }

        if ($request->filled('telegram_channel_connected')) {
            $request->boolean('telegram_channel_connected')
                ? $query->whereNotNull('telegram_channel_connected_at')
                : $query->whereNull('telegram_channel_connected_at');
        }

        $sort = in_array($request->string('sort')->toString(), [
            'id',
            'name',
            'email',
            'phone',
            'is_active',
            'locale',
            'last_login_at',
            'created_at',
        ], true) ? $request->string('sort')->toString() : 'id';

        $dir = $request->string('dir')->lower()->toString() === 'asc' ? 'asc' : 'desc';
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $users = $query->orderBy($sort, $dir)->paginate($perPage);

        return response()->json([
            'data' => UserResource::collection($users->items()),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $roles = $data['roles'];

        $user = User::query()->create(Arr::except($data, ['roles', 'password_confirmation']));
        $user->syncRoles($roles);

        app(AuditLogger::class)->log('users.created', $user, [
            'email' => $user->email,
            'roles' => $roles,
        ], "User {$user->email} created");

        return response()->json([
            'message' => __('api.users.created'),
            'user' => UserResource::make($user->load('roles')),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'message' => __('api.common.success'),
            'user' => UserResource::make($user->load('roles')),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('is_active', $data) && ! $data['is_active'] && $request->user()->is($user)) {
            $this->throwValidation('is_active', __('api.users.cannot_deactivate_self'));
        }

        if (array_key_exists('roles', $data)) {
            $this->ensureCanUpdateRoles($user, $data['roles']);
        }

        $user->fill(Arr::except($data, ['roles']))->save();

        if (array_key_exists('roles', $data)) {
            $user->syncRoles($data['roles']);
        }

        app(AuditLogger::class)->log('users.updated', $user, [
            'email' => $user->email,
            'fields' => array_keys(Arr::except($data, ['roles'])),
            'roles' => $data['roles'] ?? null,
        ], "User {$user->email} updated");

        return response()->json([
            'message' => __('api.users.updated'),
            'user' => UserResource::make($user->load('roles')),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->is($user)) {
            $this->throwValidation('user', __('api.users.cannot_delete_self'));
        }

        if ($this->isLastAdmin($user)) {
            $this->throwValidation('user', __('api.users.cannot_delete_last_admin'));
        }

        $properties = [
            'email' => $user->email,
            'name' => $user->name,
            'roles' => $user->roles()->pluck('name')->values(),
        ];

        $user->delete();

        app(AuditLogger::class)->log('users.deleted', $user, $properties, "User {$properties['email']} deleted");

        return response()->json([
            'message' => __('api.users.deleted'),
        ]);
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): JsonResponse
    {
        $isActive = $request->boolean('is_active');

        if (! $isActive && $request->user()->is($user)) {
            $this->throwValidation('is_active', __('api.users.cannot_deactivate_self'));
        }

        $user->forceFill([
            'is_active' => $isActive,
        ])->save();

        app(AuditLogger::class)->log('users.status_updated', $user, [
            'email' => $user->email,
            'is_active' => $isActive,
        ], "User {$user->email} status updated");

        return response()->json([
            'message' => __('api.users.status_updated'),
            'user' => UserResource::make($user->load('roles')),
        ]);
    }

    public function updatePassword(UpdateUserPasswordRequest $request, User $user): JsonResponse
    {
        $user->forceFill([
            'password' => $request->validated('password'),
        ])->save();

        app(AuditLogger::class)->log('users.password_updated', $user, [
            'email' => $user->email,
        ], "User {$user->email} password updated");

        return response()->json([
            'message' => __('api.users.password_updated'),
            'user' => UserResource::make($user->load('roles')),
        ]);
    }

    private function ensureCanUpdateRoles(User $user, array $roles): void
    {
        if (! $user->hasRole('admin') || in_array('admin', $roles, true)) {
            return;
        }

        if ($this->isLastAdmin($user)) {
            $this->throwValidation('roles', __('api.users.cannot_remove_last_admin'));
        }
    }

    private function isLastAdmin(User $user): bool
    {
        return $user->hasRole('admin') && User::role('admin')->count() <= 1;
    }

    private function throwValidation(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
