<?php

use App\Http\Controllers\Api\V1\Admin\AuditLogController;
use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\OrderController;
use App\Http\Controllers\Api\V1\Admin\RoleController;
use App\Http\Controllers\Api\V1\Admin\SettingController;
use App\Http\Controllers\Api\V1\Admin\TelegramSettingController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\AppSettingController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BuyerOrderController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('v1/buyer/order', [BuyerOrderController::class, 'show']);
Route::get('v1/buyer/order/invoice', [BuyerOrderController::class, 'invoice']);

Route::get('v1/app/settings', [AppSettingController::class, 'index']);
Route::post('v1/telegram/webhook', [TelegramWebhookController::class, 'handle']);

Route::prefix('v1/auth')->group(function (): void {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:sanctum')
    ->prefix('v1/profile')
    ->group(function (): void {
        Route::get('/', [ProfileController::class, 'show']);
        Route::patch('/', [ProfileController::class, 'update']);
        Route::post('avatar', [ProfileController::class, 'updateAvatar']);
        Route::delete('avatar', [ProfileController::class, 'deleteAvatar']);
        Route::patch('password', [ProfileController::class, 'updatePassword']);
        Route::patch('locale', [ProfileController::class, 'updateLocale']);
    });

Route::middleware(['auth:sanctum', 'can:active-account', 'permission:admin.access'])
    ->prefix('v1/admin')
    ->group(function (): void {
        Route::prefix('orders/{number}')->middleware('permission:orders.view')->group(function (): void {
            Route::get('/', [OrderController::class, 'show']);
            Route::put('/', [OrderController::class, 'update'])->middleware('permission:orders.update');
            Route::post('invoice', [OrderController::class, 'upload'])->middleware('permission:orders.invoice');
        });

        Route::get('dashboard', [DashboardController::class, 'index']);

        Route::get('settings', [SettingController::class, 'index'])
            ->middleware('permission:settings.view');
        Route::patch('settings', [SettingController::class, 'update'])
            ->middleware('permission:settings.update');
        Route::post('settings/logo', [SettingController::class, 'uploadLogo'])
            ->middleware('permission:settings.update');
        Route::delete('settings/logo', [SettingController::class, 'deleteLogo'])
            ->middleware('permission:settings.update');
        Route::post('settings/favicon', [SettingController::class, 'uploadFavicon'])
            ->middleware('permission:settings.update');
        Route::delete('settings/favicon', [SettingController::class, 'deleteFavicon'])
            ->middleware('permission:settings.update');

        Route::get('telegram/settings', [TelegramSettingController::class, 'index'])
            ->middleware('permission:telegram.view');
        Route::patch('telegram/settings', [TelegramSettingController::class, 'update'])
            ->middleware('permission:telegram.update');
        Route::post('telegram/test-bot', [TelegramSettingController::class, 'testBot'])
            ->middleware('permission:telegram.view');
        Route::post('telegram/webhook/set', [TelegramSettingController::class, 'setWebhook'])
            ->middleware('permission:telegram.webhook.manage');
        Route::post('telegram/webhook/delete', [TelegramSettingController::class, 'deleteWebhook'])
            ->middleware('permission:telegram.webhook.manage');
        Route::get('telegram/webhook/info', [TelegramSettingController::class, 'info'])
            ->middleware('permission:telegram.view');

        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit_logs.view');
        Route::get('audit-logs/actions', [AuditLogController::class, 'actions'])
            ->middleware('permission:audit_logs.view');

        Route::get('permissions', [RoleController::class, 'permissions'])
            ->middleware('permission:roles.view');
        Route::get('roles', [RoleController::class, 'index'])
            ->middleware('permission:roles.view|users.view');
        Route::post('roles', [RoleController::class, 'store'])
            ->middleware('permission:roles.create');
        Route::get('roles/{role}', [RoleController::class, 'show'])
            ->middleware('permission:roles.view');
        Route::patch('roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('permission:roles.delete');

        Route::get('users', [UserController::class, 'index'])
            ->middleware('permission:users.view');
        Route::post('users', [UserController::class, 'store'])
            ->middleware('permission:users.create');
        Route::get('users/{user}', [UserController::class, 'show'])
            ->middleware('permission:users.view');
        Route::patch('users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete');
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])
            ->middleware('permission:users.change_status');
        Route::patch('users/{user}/password', [UserController::class, 'updatePassword'])
            ->middleware('permission:users.change_password');
    });
