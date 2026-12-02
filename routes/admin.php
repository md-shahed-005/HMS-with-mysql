<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LocaleController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Route::get('/locale/{locale}', LocaleController::class)->name('locale.switch');
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

Route::middleware(['auth', 'verified', 'active'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // users (authorization is checked inside the controller with Gate)
    Route::get('users/export/{format}', [UserController::class, 'export'])
        ->whereIn('format', ['xlsx', 'pdf'])->name('users.export');
    Route::resource('users', UserController::class)->except('show');

    // CHANGED: Added the middleware chain here
    Route::resource('roles', RoleController::class)
        ->except('show')
        ->middleware('can:roles.manage');

    // clients (tenants): super client only
    Route::post('clients/switch', [ClientController::class, 'switch'])->name('clients.switch');
    Route::resource('clients', ClientController::class)
        ->except('show')
        ->middleware('can:clients.manage');

    Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');

    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('backups', [BackupController::class, 'run'])->name('backups.run');
    Route::get('backups/download/{file}', [BackupController::class, 'download'])->name('backups.download');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
});
