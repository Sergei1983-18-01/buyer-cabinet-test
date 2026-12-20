<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateLocaleRequest;
use App\Http\Requests\Api\V1\UpdateProfileAvatarRequest;
use App\Http\Requests\Api\V1\UpdateProfilePasswordRequest;
use App\Http\Requests\Api\V1\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'user' => UserResource::make($request->user()->load('roles')),
        ]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->fill($request->validated())->save();

        if ($user->locale) {
            app()->setLocale($user->locale);
        }

        app(AuditLogger::class)->log('profile.updated', $user, [
            'fields' => array_keys($request->validated()),
            'email' => $user->email,
        ], 'Profile updated');

        return response()->json([
            'message' => __('api.profile.updated'),
            'user' => UserResource::make($user->load('roles')),
        ]);
    }

    public function updatePassword(UpdateProfilePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('api.profile.current_password_invalid'),
            ]);
        }

        $user->forceFill([
            'password' => $data['password'],
        ])->save();

        app(AuditLogger::class)->log('profile.password_updated', $user, [
            'email' => $user->email,
        ], 'Profile password updated');

        return response()->json([
            'message' => __('api.profile.password_updated'),
        ]);
    }

    public function updateAvatar(UpdateProfileAvatarRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $file = $request->file('avatar');
        $extension = $file->getClientOriginalExtension();
        $filename = 'avatar_'.now()->timestamp.'_'.Str::random(8).'.'.$extension;
        $path = $file->storeAs("avatars/users/{$user->id}", $filename, 'public');

        $user->forceFill([
            'avatar' => $path,
        ])->save();

        app(AuditLogger::class)->log('profile.avatar_updated', $user, [
            'avatar' => $path,
        ], 'Profile avatar updated');

        return response()->json([
            'message' => __('api.profile.avatar_updated'),
            'user' => UserResource::make($user->load('roles')),
        ]);
    }

    public function deleteAvatar(Request $request): JsonResponse
    {
        $user = $request->user();
        $oldAvatar = $user->avatar;

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->forceFill([
            'avatar' => null,
        ])->save();

        app(AuditLogger::class)->log('profile.avatar_deleted', $user, [
            'old_avatar' => $oldAvatar,
        ], 'Profile avatar deleted');

        return response()->json([
            'message' => __('api.profile.avatar_deleted'),
            'user' => UserResource::make($user->load('roles')),
        ]);
    }

    public function updateLocale(UpdateLocaleRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->forceFill([
            'locale' => $request->validated('locale'),
        ])->save();

        app()->setLocale($user->locale);

        return response()->json([
            'message' => __('api.common.saved'),
            'user' => UserResource::make($user->load('roles')),
        ]);
    }
}
