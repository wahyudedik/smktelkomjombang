<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceController;

Route::middleware(['auth', 'verified', 'role:guru|admin|superadmin'])->prefix('admin/absensi')->name('admin.absensi.')->group(function () {
    Route::get('/', [AttendanceController::class, 'index'])->name('index');
    Route::get('/logs', [AttendanceController::class, 'logs'])->name('logs');
    Route::get('/devices', [AttendanceController::class, 'devices'])->name('devices.index');
    Route::put('/devices/{device}', [AttendanceController::class, 'updateDevice'])->name('devices.update');
    Route::delete('/devices/{device}', [AttendanceController::class, 'destroyDevice'])->name('devices.destroy');
    Route::get('/mapping', [AttendanceController::class, 'mapping'])->name('mapping.index');
    Route::post('/mapping', [AttendanceController::class, 'storeMapping'])->name('mapping.store');

    // User Management (CRUD PIN mapping)
    Route::get('/users/import', [App\Http\Controllers\AttendanceUserController::class, 'importForm'])->name('users.import');
    Route::post('/users/import', [App\Http\Controllers\AttendanceUserController::class, 'import'])->name('users.import.store');
    Route::get('/users', [App\Http\Controllers\AttendanceUserController::class, 'index'])->name('users.index');
    Route::post('/users', [App\Http\Controllers\AttendanceUserController::class, 'store'])->name('users.store');
    Route::get('/users/{identity}/edit', [App\Http\Controllers\AttendanceUserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{identity}', [App\Http\Controllers\AttendanceUserController::class, 'update'])->name('users.update');
    Route::delete('/users/{identity}', [App\Http\Controllers\AttendanceUserController::class, 'destroy'])->name('users.destroy');
    Route::get('/users/{identity}/sync-status', [App\Http\Controllers\AttendanceUserController::class, 'syncStatus'])->name('users.sync-status');
    Route::post('/users/sync-all', [App\Http\Controllers\AttendanceUserController::class, 'syncAll'])
        ->middleware('throttle:5,1') // Max 5 sync-all operations per minute
        ->name('users.sync-all');

    Route::get('/users/import/template', [App\Http\Controllers\AttendanceUserController::class, 'downloadTemplate'])->name('users.import.template');
    Route::post('/users/auto-map', [App\Http\Controllers\AttendanceUserController::class, 'autoMap'])->name('users.auto-map');

    // Biometric Enrollment (NEW)
    Route::get('/biometric', [App\Http\Controllers\BiometricEnrollmentController::class, 'index'])->name('biometric.index');
    Route::get('/biometric/{identity}/fingerprint', [App\Http\Controllers\BiometricEnrollmentController::class, 'enrollFingerprintForm'])->name('biometric.fingerprint.form');
    Route::post('/biometric/{identity}/fingerprint', [App\Http\Controllers\BiometricEnrollmentController::class, 'enrollFingerprint'])->name('biometric.fingerprint.store');
    Route::get('/biometric/{identity}/face', [App\Http\Controllers\BiometricEnrollmentController::class, 'enrollFaceForm'])->name('biometric.face.form');
    Route::post('/biometric/{identity}/face', [App\Http\Controllers\BiometricEnrollmentController::class, 'enrollFace'])->name('biometric.face.store');
    Route::get('/biometric/{identity}/rfid', [App\Http\Controllers\BiometricEnrollmentController::class, 'enrollRFIDForm'])->name('biometric.rfid.form');
    Route::post('/biometric/{identity}/rfid', [App\Http\Controllers\BiometricEnrollmentController::class, 'enrollRFID'])->name('biometric.rfid.store');
    Route::post('/biometric/test-connection', [App\Http\Controllers\BiometricEnrollmentController::class, 'testConnection'])
        ->middleware('throttle:5,1') // Max 5 test connections per minute
        ->name('biometric.test-connection');

    // Export (NEW)
    Route::get('/export', [App\Http\Controllers\AttendanceExportController::class, 'index'])->name('export.index');
    Route::post('/export/daily', [App\Http\Controllers\AttendanceExportController::class, 'exportDaily'])
        ->middleware('throttle:10,1') // Max 10 exports per minute
        ->name('export.daily');
    Route::post('/export/period', [App\Http\Controllers\AttendanceExportController::class, 'exportPeriod'])
        ->middleware('throttle:10,1') // Max 10 exports per minute
        ->name('export.period');
    Route::post('/export/summary', [App\Http\Controllers\AttendanceExportController::class, 'exportSummary'])
        ->middleware('throttle:10,1') // Max 10 exports per minute
        ->name('export.summary');
    Route::post('/export/user/{identity}', [App\Http\Controllers\AttendanceExportController::class, 'exportUserDetail'])
        ->middleware('throttle:10,1') // Max 10 exports per minute
        ->name('export.user');

    // Export PDF
    Route::post('/export/pdf/daily', [App\Http\Controllers\AttendanceExportController::class, 'exportDailyPdf'])
        ->middleware('throttle:10,1') // Max 10 PDF exports per minute
        ->name('export.pdf.daily');
    Route::post('/export/pdf/period', [App\Http\Controllers\AttendanceExportController::class, 'exportPeriodPdf'])
        ->middleware('throttle:10,1') // Max 10 PDF exports per minute
        ->name('export.pdf.period');
    Route::post('/export/pdf/summary', [App\Http\Controllers\AttendanceExportController::class, 'exportSummaryPdf'])
        ->middleware('throttle:10,1') // Max 10 PDF exports per minute
        ->name('export.pdf.summary');

    // Report (NEW)
    Route::get('/report', [App\Http\Controllers\AttendanceReportController::class, 'index'])->name('report.index');
    Route::get('/report/daily', [App\Http\Controllers\AttendanceReportController::class, 'daily'])->name('report.daily');
    Route::get('/report/weekly', [App\Http\Controllers\AttendanceReportController::class, 'weekly'])->name('report.weekly');
    Route::get('/report/monthly', [App\Http\Controllers\AttendanceReportController::class, 'monthly'])->name('report.monthly');
    Route::get('/report/user/{identity}', [App\Http\Controllers\AttendanceReportController::class, 'userDetail'])->name('report.user-detail');
    Route::get('/report/latecomers', [App\Http\Controllers\AttendanceReportController::class, 'latecomers'])->name('report.latecomers');

    // Izin/Sakit/Alpha (rate limited: max 10 per minute)
    Route::resource('excuses', App\Http\Controllers\AttendanceExcuseController::class)
        ->except(['show', 'edit', 'update', 'destroy']);
    Route::get('/excuses/{excuse}', [App\Http\Controllers\AttendanceExcuseController::class, 'show'])->name('excuses.show');
    Route::get('/excuses/{excuse}/edit', [App\Http\Controllers\AttendanceExcuseController::class, 'edit'])->name('excuses.edit');
    Route::put('/excuses/{excuse}', [App\Http\Controllers\AttendanceExcuseController::class, 'update'])->name('excuses.update');
    Route::delete('/excuses/{excuse}', [App\Http\Controllers\AttendanceExcuseController::class, 'destroy'])->name('excuses.destroy');
    Route::post('/excuses', [App\Http\Controllers\AttendanceExcuseController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('excuses.store');
    Route::post('/excuses/{excuse}/approve', [App\Http\Controllers\AttendanceExcuseController::class, 'approve'])
        ->middleware('throttle:20,1')
        ->name('excuses.approve');
    Route::post('/excuses/{excuse}/reject', [App\Http\Controllers\AttendanceExcuseController::class, 'reject'])
        ->middleware('throttle:20,1')
        ->name('excuses.reject');

    // Settings (admin|superadmin only — already scoped by middleware above)
    Route::middleware(['role:admin|superadmin'])->group(function () {
        Route::get('/settings', [App\Http\Controllers\AttendanceSettingController::class, 'index'])->name('settings');
        Route::put('/settings', [App\Http\Controllers\AttendanceSettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/reset', [App\Http\Controllers\AttendanceSettingController::class, 'reset'])->name('settings.reset');
        Route::get('/settings/export', [App\Http\Controllers\AttendanceSettingController::class, 'export'])->name('settings.export');
        Route::post('/settings/import', [App\Http\Controllers\AttendanceSettingController::class, 'import'])->name('settings.import');
    });
});
