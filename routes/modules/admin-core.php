<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperadminController;
use App\Http\Controllers\InstagramSettingController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\DataManagementController;
use App\Http\Controllers\ThemeSettingController;
use App\Http\Controllers\LocaleController;

// ========================================
// ADMIN PANEL (All authenticated users)
// ========================================

// Single admin dashboard - redirects based on user role
Route::get('/admin', [DashboardController::class, 'index'])->middleware(['auth', 'verified.email'])->name('admin.dashboard');
Route::get('/admin/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified.email'])->name('admin.dashboard.redirect');
Route::get('/admin/dashboard/stats', [DashboardController::class, 'stats'])->middleware(['auth', 'verified.email'])->name('admin.dashboard.api.stats');

// Admin profile management
Route::middleware('auth')->group(function () {
    Route::get('/admin/profile', [ProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::patch('/admin/profile', [ProfileController::class, 'update'])->name('admin.profile.update');
    Route::delete('/admin/profile', [ProfileController::class, 'destroy'])->name('admin.profile.destroy');
});

// ========================================
// SUPERADMIN ROUTES (Superadmin only)
// ========================================

Route::middleware(['auth', 'verified', 'role:superadmin'])->prefix('admin/superadmin')->name('admin.superadmin.')->group(function () {
    Route::get('/', [SuperadminController::class, 'dashboard'])->name('dashboard');

    // User Management
    Route::get('/users', [SuperadminController::class, 'users'])->name('users');
    Route::get('/users/create', [SuperadminController::class, 'createUser'])->name('users.create');
    Route::post('/users', [SuperadminController::class, 'storeUser'])->name('users.store');

    // User Import/Export (must be before {user} routes to avoid conflicts)
    Route::get('/users/import', [SuperadminController::class, 'importUsers'])->name('users.import');
    Route::get('/users/import/template', [SuperadminController::class, 'downloadUserTemplate'])->name('users.downloadTemplate');
    Route::post('/users/import', [SuperadminController::class, 'processUserImport'])->name('users.processImport')->middleware('throttle:10,1'); // Max 10 imports per minute
    Route::get('/users/export', [SuperadminController::class, 'exportUsers'])->name('users.export');

    // User CRUD with model binding (must be after specific routes)
    Route::get('/users/{user}', [SuperadminController::class, 'showUser'])->name('users.show');
    Route::get('/users/{user}/edit', [SuperadminController::class, 'editUser'])->name('users.edit');
    Route::put('/users/{user}', [SuperadminController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{user}', [SuperadminController::class, 'destroyUser'])->name('users.destroy');

    // Instagram Settings Management
    Route::get('/instagram-settings', [InstagramSettingController::class, 'index'])->name('instagram-settings');
    Route::post('/instagram-settings', [InstagramSettingController::class, 'store'])->name('instagram-settings.store');
    Route::post('/instagram-settings/test-connection', [InstagramSettingController::class, 'testConnection'])
        ->middleware('throttle:5,1') // Max 5 test connections per minute
        ->name('instagram-settings.test-connection');
    Route::post('/instagram-settings/sync', [InstagramSettingController::class, 'syncData'])
        ->middleware('throttle:10,1') // Max 10 sync operations per minute
        ->name('instagram-settings.sync');
    Route::post('/instagram-settings/deactivate', [InstagramSettingController::class, 'deactivate'])->name('instagram-settings.deactivate');
    Route::get('/instagram-settings/current', [InstagramSettingController::class, 'getSettings'])->name('instagram-settings.current');

    // Bulk Import Management
    Route::prefix('bulk-import')->name('bulk-import.')->group(function () {
        Route::get('/', [App\Http\Controllers\BulkImportController::class, 'index'])->name('index');
        Route::post('/process', [App\Http\Controllers\BulkImportController::class, 'processBulkImport'])
            ->middleware('throttle:bulk') // Max 5 bulk imports per minute
            ->name('process');
        Route::get('/template/{module}', [App\Http\Controllers\BulkImportController::class, 'downloadTemplate'])->name('template');
    });

    // Async Job Management (background imports/exports)
    Route::prefix('async-jobs')->name('async-jobs.')->group(function () {
        Route::get('/', [App\Http\Controllers\AsyncJobController::class, 'index'])->name('index');
        Route::get('/{job}/status', [App\Http\Controllers\AsyncJobController::class, 'status'])->name('status');
        Route::get('/{job}/download', [App\Http\Controllers\AsyncJobController::class, 'download'])->name('download');
        Route::post('/{job}/cancel', [App\Http\Controllers\AsyncJobController::class, 'cancel'])->name('cancel');
        Route::post('/import/{module}', [App\Http\Controllers\AsyncJobController::class, 'dispatchImport'])
            ->middleware('throttle:10,1') // Max 10 async imports per minute
            ->name('import');
        Route::post('/export/{module}', [App\Http\Controllers\AsyncJobController::class, 'dispatchExport'])
            ->middleware('throttle:10,1') // Max 10 async exports per minute
            ->name('export');
    });
});

// Permission Management Routes
Route::middleware(['auth', 'verified', 'role:superadmin|admin'])->prefix('admin')->name('admin.')->group(function () {
    // Registered before the resource routes so "bulk-create" is not swallowed
    // by the permissions/{permission} show route.
    Route::get('permissions/bulk-create', [App\Http\Controllers\PermissionController::class, 'bulkCreate'])->name('permissions.bulk-create');
    Route::post('permissions/bulk-create', [App\Http\Controllers\PermissionController::class, 'bulkStore'])->name('permissions.bulk-store');
    Route::resource('permissions', App\Http\Controllers\PermissionController::class);
});

// Audit Logs (Access: superadmin only)
Route::middleware(['auth', 'verified', 'role:superadmin'])->prefix('admin/audit-logs')->name('admin.audit-logs.')->group(function () {
    Route::get('/', [App\Http\Controllers\AuditLogController::class, 'index'])->name('index');
    Route::get('/export', [App\Http\Controllers\AuditLogController::class, 'export'])->name('export');
    Route::get('/{auditLog}', [App\Http\Controllers\AuditLogController::class, 'show'])->name('show');
});

// Role Management (Access: superadmin only)
Route::middleware(['auth', 'verified', 'role:superadmin'])->prefix('admin/roles')->name('admin.roles.')->group(function () {
    Route::get('/', [App\Http\Controllers\RoleManagementController::class, 'index'])->name('index');
    Route::get('/create', [App\Http\Controllers\RoleManagementController::class, 'create'])->name('create');
    Route::post('/', [App\Http\Controllers\RoleManagementController::class, 'store'])->name('store');
    Route::get('/{role}/edit', [App\Http\Controllers\RoleManagementController::class, 'edit'])->name('edit');
    Route::put('/{role}', [App\Http\Controllers\RoleManagementController::class, 'update'])->name('update');
    Route::delete('/{role}', [App\Http\Controllers\RoleManagementController::class, 'destroy'])->name('destroy');
    Route::get('/{role}/assign-users', [App\Http\Controllers\RoleManagementController::class, 'assignUsers'])->name('assign-users');
    Route::post('/{role}/sync-users', [App\Http\Controllers\RoleManagementController::class, 'syncUsers'])
        ->middleware('throttle:10,1') // Max 10 role sync operations per minute
        ->name('sync-users');
});

// ========================================
// SETTINGS & API ROUTES (Admin only)
// ========================================

Route::middleware(['auth', 'verified', 'role:admin|superadmin', 'permission:settings.view|settings.manage'])->prefix('admin')->name('admin.')->group(function () {
    // Settings Routes (Admin only — requires settings.view or settings.manage permission)
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index')->middleware('permission:settings.view');
    Route::get('/settings/data-management', [SettingsController::class, 'dataManagement'])->name('settings.data-management')->middleware('permission:settings.manage');
    Route::get('/settings/kelas-jurusan', [SettingsController::class, 'kelasJurusan'])->name('settings.kelas-jurusan')->middleware('permission:settings.manage');

    // Data Management CRUD Routes
    Route::prefix('settings/data-management')->name('settings.data-management.')->group(function () {
        // Kelas routes
        Route::post('/kelas', [DataManagementController::class, 'storeKelas'])->name('kelas.store');
        Route::put('/kelas/{id}', [DataManagementController::class, 'updateKelas'])->name('kelas.update');
        Route::delete('/kelas/{id}', [DataManagementController::class, 'deleteKelas'])->name('kelas.delete');

        // Jurusan routes
        Route::post('/jurusan', [DataManagementController::class, 'storeJurusan'])->name('jurusan.store');
        Route::put('/jurusan/{id}', [DataManagementController::class, 'updateJurusan'])->name('jurusan.update');
        Route::delete('/jurusan/{id}', [DataManagementController::class, 'deleteJurusan'])->name('jurusan.delete');

        // Ekstrakurikuler routes
        Route::post('/ekstrakurikuler', [DataManagementController::class, 'storeEkstrakurikuler'])->name('ekstrakurikuler.store');
        Route::put('/ekstrakurikuler/{id}', [DataManagementController::class, 'updateEkstrakurikuler'])->name('ekstrakurikuler.update');
        Route::delete('/ekstrakurikuler/{id}', [DataManagementController::class, 'deleteEkstrakurikuler'])->name('ekstrakurikuler.delete');

        // Mata Pelajaran routes
        Route::post('/mata-pelajaran', [DataManagementController::class, 'storeMataPelajaran'])->name('mata-pelajaran.store');
        Route::put('/mata-pelajaran/{id}', [DataManagementController::class, 'updateMataPelajaran'])->name('mata-pelajaran.update');
        Route::delete('/mata-pelajaran/{id}', [DataManagementController::class, 'deleteMataPelajaran'])->name('mata-pelajaran.delete');
    });

    // Landing Page Management Routes (requires settings.manage or settings.landing-page)
    Route::get('/settings/landing-page', [SettingsController::class, 'landingPage'])->name('settings.landing-page')->middleware('permission:settings.manage|settings.landing-page');
    Route::post('/settings/landing-page', [SettingsController::class, 'updateLandingPage'])->name('settings.landing-page.update')->middleware('permission:settings.manage|settings.landing-page');
    Route::post('/settings/landing-page/reset', [SettingsController::class, 'resetLandingPage'])->name('settings.landing-page.reset')->middleware('permission:settings.manage|settings.landing-page');

    // Quick Menu Manager — CRUD menu langsung dari landing-page settings (tanpa buka Pages Management per item)
    Route::patch('/settings/landing-page/menu/{page}/title', [SettingsController::class, 'updateMenuTitle'])
        ->name('settings.landing-page.menu.title')->middleware('permission:settings.manage|settings.landing-page');
    Route::patch('/settings/landing-page/menu/{page}/toggle', [SettingsController::class, 'toggleMenuVisibility'])
        ->name('settings.landing-page.menu.toggle')->middleware('permission:settings.manage|settings.landing-page');
    Route::patch('/settings/landing-page/menu/{page}/move', [SettingsController::class, 'moveMenu'])
        ->name('settings.landing-page.menu.move')->middleware('permission:settings.manage|settings.landing-page');
    Route::patch('/settings/landing-page/menu/{page}/add', [SettingsController::class, 'addPageToMenu'])
        ->name('settings.landing-page.menu.add')->middleware('permission:settings.manage|settings.landing-page');
    Route::get('/settings/seo', [SettingsController::class, 'seoSettings'])->name('settings.seo')->middleware('permission:settings.manage');
    Route::post('/settings/seo', [SettingsController::class, 'updateSeoSettings'])->name('settings.seo.update')->middleware('permission:settings.manage');

    // Theme Settings Management Routes
    //
    // ⚠️ GATE WAJIB memakai nama permission SINGULAR yang benar-benar dideklarasikan
    // di PermissionSeeder: `theme.view` (lihat/baca) dan `theme.manage` (ubah/kelola).
    // Dulu blok ini memakai `themes.view` / `themes.edit` (PLURAL) yang TIDAK PERNAH
    // dideklarasikan seeder mana pun (hanya lahir dari RolePermissionSeeder yang
    // @deprecated) sehingga CheckPermission -> PermissionDoesNotExist -> 403, dan
    // menu Tema tidak bisa dibuka admin pada instalasi bersih.
    // Aturan: satu kemampuan = satu nama permission. JANGAN dikembalikan ke plural.
    Route::prefix('settings/themes')->name('themes.')->group(function () {
        Route::get('/', [ThemeSettingController::class, 'index'])->name('index')->middleware('permission:theme.view');
        Route::get('/{theme}/edit', [ThemeSettingController::class, 'edit'])->name('edit')->middleware('permission:theme.manage');
        Route::put('/{theme}', [ThemeSettingController::class, 'update'])->name('update')->middleware('permission:theme.manage');
        Route::post('/{theme}/seed-defaults', [ThemeSettingController::class, 'seedDefaults'])
            ->middleware(['permission:theme.manage', 'throttle:bulk']) // Max 5 seed operations per minute
            ->name('seed-defaults');
        Route::post('/{theme}/reset-defaults', [ThemeSettingController::class, 'resetDefaults'])
            ->middleware(['permission:theme.manage', 'throttle:bulk']) // Max 5 reset operations per minute
            ->name('reset-defaults');

        // P3-6.1: Theme Preview
        Route::get('/{theme}/preview', [ThemeSettingController::class, 'preview'])->name('preview')->middleware('permission:theme.view');

        // P3-6.2: Theme Clone
        Route::post('/{theme}/clone', [ThemeSettingController::class, 'cloneTheme'])
            ->middleware(['permission:theme.manage', 'throttle:bulk']) // Max 5 clone operations per minute
            ->name('clone');

        // P3-6.3: Import/Export
        Route::get('/{theme}/export', [ThemeSettingController::class, 'exportTheme'])->name('export')->middleware('permission:theme.view');
        Route::get('/{theme}/import', [ThemeSettingController::class, 'importForm'])->name('import')->middleware('permission:theme.view');
        Route::post('/{theme}/import', [ThemeSettingController::class, 'importTheme'])->name('import-process')->middleware('permission:theme.manage');

        // P3-6.4: Theme Comparison
        Route::get('/compare', [ThemeSettingController::class, 'compare'])->name('compare')->middleware('permission:theme.view');

        // P3-6.5: Theme Analytics
        Route::get('/analytics', [ThemeSettingController::class, 'analytics'])->name('analytics')->middleware('permission:theme.view');
        Route::get('/analytics/data', [ThemeSettingController::class, 'analyticsData'])->name('analytics-data')->middleware('permission:theme.view');
    });

    // Analytics Dashboard
    Route::get('/analytics', [App\Http\Controllers\AnalyticsController::class, 'index'])->name('analytics');
    Route::get('/analytics/data', [App\Http\Controllers\AnalyticsController::class, 'getData'])->name('analytics.data');
    Route::get('/analytics/export', [App\Http\Controllers\AnalyticsController::class, 'export'])->name('analytics.export');

    // System Health Dashboard
    Route::get('/system/health', [App\Http\Controllers\SystemHealthController::class, 'index'])->name('system.health');

    // Log Monitoring
    Route::prefix('log-monitoring')->name('log-monitoring.')->group(function () {
        Route::get('/', [App\Http\Controllers\LogMonitoringController::class, 'index'])->name('index');
        Route::get('/{filename}', [App\Http\Controllers\LogMonitoringController::class, 'show'])->name('show')->where('filename', '[a-zA-Z0-9._-]+');
        Route::get('/{filename}/download', [App\Http\Controllers\LogMonitoringController::class, 'download'])->name('download')->where('filename', '[a-zA-Z0-9._-]+');
        Route::delete('/{filename}', [App\Http\Controllers\LogMonitoringController::class, 'destroy'])->name('delete')->where('filename', '[a-zA-Z0-9._-]+');
        Route::delete('/{filename}/clear', [App\Http\Controllers\LogMonitoringController::class, 'clear'])->name('clear')->where('filename', '[a-zA-Z0-9._-]+');
    });

    // Notification Center
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/{id}/mark-read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::delete('/notifications/{id}', [App\Http\Controllers\NotificationController::class, 'delete'])->name('notifications.delete');

    // Notification Preferences & History
    Route::get('/notifications/preferences', [App\Http\Controllers\NotificationPreferenceController::class, 'index'])->name('notifications.preferences');
    Route::put('/notifications/preferences', [App\Http\Controllers\NotificationPreferenceController::class, 'update'])->name('notifications.preferences.update');
    Route::post('/notifications/preferences/reset', [App\Http\Controllers\NotificationPreferenceController::class, 'reset'])->name('notifications.preferences.reset');
    Route::get('/notifications/history', [App\Http\Controllers\NotificationPreferenceController::class, 'history'])->name('notifications.history');
});

// Push Notifications (Access: All authenticated users)
Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/push/subscribe', [App\Http\Controllers\PushNotificationController::class, 'subscribe'])
        ->middleware('throttle:30,1') // Max 30 subscribe operations per minute
        ->name('push.subscribe');
    Route::post('/push/unsubscribe', [App\Http\Controllers\PushNotificationController::class, 'unsubscribe'])
        ->middleware('throttle:30,1') // Max 30 unsubscribe operations per minute
        ->name('push.unsubscribe');
    Route::get('/push/vapid-key', [App\Http\Controllers\PushNotificationController::class, 'vapidPublicKey'])->name('push.vapid-key');
});

Route::middleware(['auth', 'verified', 'role:admin|superadmin'])->prefix('admin')->name('admin.')->group(function () {


    // User Management (Superadmin only)
    Route::prefix('user-management')->name('user-management.')->group(function () {
        Route::get('/', [App\Http\Controllers\UserManagementController::class, 'index'])->name('index');
        Route::post('/invite', [App\Http\Controllers\UserManagementController::class, 'inviteUser'])
            ->middleware('throttle:5,1') // Max 5 user invites per minute
            ->name('invite');
        Route::post('/create', [App\Http\Controllers\UserManagementController::class, 'createUser'])
            ->middleware('throttle:5,1') // Max 5 user creations per minute
            ->name('create');
        Route::get('/users/{user}/edit', [App\Http\Controllers\UserManagementController::class, 'editUser'])->name('edit');
        Route::put('/users/{user}', [App\Http\Controllers\UserManagementController::class, 'updateUser'])->name('update');
        Route::delete('/users/{user}', [App\Http\Controllers\UserManagementController::class, 'deleteUser'])->name('delete');
        Route::post('/users/{user}/toggle-status', [App\Http\Controllers\UserManagementController::class, 'toggleUserStatus'])
            ->middleware('throttle:10,1') // Max 10 status toggles per minute
            ->name('toggle-status');
        Route::get('/roles', [App\Http\Controllers\UserManagementController::class, 'getUserRoles'])->name('roles');
    });

    // Role & Permission Management (Superadmin only - moved outside admin|superadmin group)
});

// Role & Permission Management (Superadmin ONLY - separate group for strict security)
Route::middleware(['auth', 'verified', 'role:superadmin'])->prefix('admin/role-permissions')->name('admin.role-permissions.')->group(function () {
    Route::get('/', [App\Http\Controllers\RolePermissionController::class, 'index'])->name('index');
    Route::post('/roles', [App\Http\Controllers\RolePermissionController::class, 'createRole'])->name('store');
    Route::put('/roles/{role}', [App\Http\Controllers\RolePermissionController::class, 'updateRole'])->name('update');
    Route::delete('/roles/{role}', [App\Http\Controllers\RolePermissionController::class, 'deleteRole'])->name('destroy');
    Route::post('/assign-role', [App\Http\Controllers\RolePermissionController::class, 'assignRoleToUser'])->name('assign-role');
    Route::post('/remove-role', [App\Http\Controllers\RolePermissionController::class, 'removeRoleFromUser'])->name('remove-role');
    Route::get('/roles/{role}/permissions', [App\Http\Controllers\RolePermissionController::class, 'getRolePermissions'])->name('role-permissions');
    Route::get('/users', [App\Http\Controllers\RolePermissionController::class, 'getUsersWithRoles'])->name('users');
});

// Profile (Breeze standard)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Email Verification Routes - handled in routes/auth.php

Route::get('/email/verify/resend', [App\Http\Controllers\Auth\EmailVerificationController::class, 'resendForGuest'])
    ->middleware('throttle:email-verify') // Max 3 email verification resend per minute
    ->name('verification.resend-guest');
Route::post('/email/verify/resend', [App\Http\Controllers\Auth\EmailVerificationController::class, 'resendForGuest'])
    ->middleware('throttle:email-verify') // Max 3 email verification resend per minute
    ->name('verification.resend-guest.post');

// Email Verification for Authenticated Users (moved from auth.php)
Route::post('/email/verify/resend-auth', [App\Http\Controllers\Auth\EmailVerificationController::class, 'resend'])
    ->middleware(['auth', 'throttle:email-verify']) // Max 3 email verification resend per minute
    ->name('verification.resend');
