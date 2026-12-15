<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\IpamController;
use App\Http\Controllers\PermissionTemplateController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::put('/api/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password');

    Route::get('/', [IpamController::class, 'index'])->name('dashboard');

    Route::prefix('api')->group(function (): void {
        Route::get('/ipam/state', [IpamController::class, 'state']);
        Route::post('/ipam/import', [IpamController::class, 'importJson']);
        Route::post('/ipam/reset-default', [IpamController::class, 'resetDefault']);

        Route::post('/subnets', [IpamController::class, 'storeSubnet']);
        Route::put('/subnets/{subnet}', [IpamController::class, 'updateSubnet']);
        Route::delete('/subnets/{subnet}', [IpamController::class, 'destroySubnet']);

        Route::post('/subnets/{subnet}/hosts', [IpamController::class, 'storeHost']);
        Route::put('/hosts/{host}', [IpamController::class, 'updateHost']);
        Route::delete('/hosts/{host}', [IpamController::class, 'destroyHost']);
        Route::patch('/hosts/{host}/cycle-status', [IpamController::class, 'cycleHostStatus']);

        Route::get('/activity-logs', [ActivityLogController::class, 'index']);
        Route::get('/activity-logs/export-csv', [ActivityLogController::class, 'exportCsv']);

        Route::middleware('admin')->group(function (): void {
            Route::delete('/activity-logs/purge', [ActivityLogController::class, 'purge']);

            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::put('/users/{user}', [UserController::class, 'update']);
            Route::delete('/users/{user}', [UserController::class, 'destroy']);
            Route::post('/users/{user}/revoke-sessions', [UserController::class, 'revokeSessions']);

            Route::get('/permission-templates', [PermissionTemplateController::class, 'index']);
            Route::post('/permission-templates', [PermissionTemplateController::class, 'store']);
            Route::put('/permission-templates/{permissionTemplate}', [PermissionTemplateController::class, 'update']);
            Route::delete('/permission-templates/{permissionTemplate}', [PermissionTemplateController::class, 'destroy']);
        });
    });
});
