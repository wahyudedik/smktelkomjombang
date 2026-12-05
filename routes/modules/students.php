<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\KelulusanController;

// ========================================
// MODULE MANAGEMENT ROUTES (Role-based access)
// ========================================

// Guru Management (Access: guru, admin, superadmin)
Route::middleware(['auth', 'verified', 'role:guru|admin|superadmin'])->prefix('admin/guru')->name('admin.guru.')->group(function () {
    // Import/Export routes (must be before resource routes)
    Route::get('/import', [GuruController::class, 'import'])->name('import');
    Route::get('/import/template', [GuruController::class, 'downloadTemplate'])->name('downloadTemplate');
    Route::post('/import', [GuruController::class, 'processImport'])->name('processImport')->middleware('throttle:10,1'); // Max 10 imports per minute
    Route::get('/export', [GuruController::class, 'export'])->name('export')->middleware('throttle:10,1');
    Route::get('/export/pdf', [GuruController::class, 'exportPdf'])->name('export.pdf')->middleware('throttle:10,1');
    Route::get('/export/json', [GuruController::class, 'exportJson'])->name('export.json')->middleware('throttle:10,1');
    Route::get('/export/xml', [GuruController::class, 'exportXml'])->name('export.xml')->middleware('throttle:10,1');

    // Subject management routes
    Route::post('/add-subject', [GuruController::class, 'addSubject'])->name('addSubject');

    // CRUD routes
    Route::get('/', [GuruController::class, 'index'])->name('index');
    Route::get('/create', [GuruController::class, 'create'])->name('create');
    Route::post('/', [GuruController::class, 'store'])->name('store');
    Route::get('/{guru}', [GuruController::class, 'show'])->name('show');
    Route::get('/{guru}/edit', [GuruController::class, 'edit'])->name('edit');
    Route::put('/{guru}', [GuruController::class, 'update'])->name('update');
    Route::delete('/{guru}', [GuruController::class, 'destroy'])->name('destroy');
});

// Siswa Management (Access: guru, admin, superadmin)
Route::middleware(['auth', 'verified', 'role:guru|admin|superadmin'])->prefix('admin/siswa')->name('admin.siswa.')->group(function () {
    // Import/Export routes (must be before resource routes)
    Route::get('/import', [SiswaController::class, 'import'])->name('import');
    Route::get('/import/template', [SiswaController::class, 'downloadTemplate'])->name('downloadTemplate');
    Route::post('/import', [SiswaController::class, 'processImport'])->name('processImport')->middleware('throttle:10,1'); // Max 10 imports per minute
    Route::get('/export', [SiswaController::class, 'export'])->name('export')->middleware('throttle:10,1');
    Route::get('/export/pdf', [SiswaController::class, 'exportPdf'])->name('export.pdf')->middleware('throttle:10,1');
    Route::get('/export/json', [SiswaController::class, 'exportJson'])->name('export.json')->middleware('throttle:10,1');
    Route::get('/export/xml', [SiswaController::class, 'exportXml'])->name('export.xml')->middleware('throttle:10,1');

    // CRUD routes
    Route::get('/', [SiswaController::class, 'index'])->name('index');
    Route::get('/create', [SiswaController::class, 'create'])->name('create');
    Route::post('/', [SiswaController::class, 'store'])->name('store');
    Route::get('/{siswa}', [SiswaController::class, 'show'])->name('show');
    Route::get('/{siswa}/edit', [SiswaController::class, 'edit'])->name('edit');
    Route::put('/{siswa}', [SiswaController::class, 'update'])->name('update');
    Route::delete('/{siswa}', [SiswaController::class, 'destroy'])->name('destroy');
});

// E-Lulus Management (Access: admin, superadmin, guru)
Route::middleware(['auth', 'verified', 'role:admin|superadmin|guru'])->prefix('admin/lulus')->name('admin.lulus.')->group(function () {
    // Import/Export routes (must be before resource routes)
    Route::get('/import', [KelulusanController::class, 'import'])->name('import')->middleware('permission:kelulusan.import');
    Route::get('/import/template', [KelulusanController::class, 'downloadTemplate'])->name('downloadTemplate')->middleware('permission:kelulusan.import');
    Route::post('/import', [KelulusanController::class, 'processImport'])->name('processImport')->middleware(['permission:kelulusan.import', 'throttle:10,1']);
    Route::get('/export', [KelulusanController::class, 'export'])->name('export')->middleware(['permission:kelulusan.export', 'throttle:10,1']);
    Route::get('/export/pdf', [KelulusanController::class, 'exportPdf'])->name('export.pdf')->middleware(['permission:kelulusan.export', 'throttle:10,1']);
    Route::get('/export/json', [KelulusanController::class, 'exportJson'])->name('export.json')->middleware(['permission:kelulusan.export', 'throttle:10,1']);
    Route::get('/export/xml', [KelulusanController::class, 'exportXml'])->name('export.xml')->middleware(['permission:kelulusan.export', 'throttle:10,1']);
    Route::get('/check', [KelulusanController::class, 'checkStatus'])->name('check');
    Route::post('/check', [KelulusanController::class, 'processCheck'])->name('check.process');

    // CRUD routes
    Route::get('/', [KelulusanController::class, 'index'])->name('index')->middleware('permission:kelulusan.view');
    Route::get('/create', [KelulusanController::class, 'create'])->name('create')->middleware('permission:kelulusan.create');
    Route::post('/', [KelulusanController::class, 'store'])->name('store')->middleware('permission:kelulusan.create');
    Route::get('/{kelulusan}', [KelulusanController::class, 'show'])->name('show')->middleware('permission:kelulusan.view');
    Route::get('/{kelulusan}/edit', [KelulusanController::class, 'edit'])->name('edit')->middleware('permission:kelulusan.edit');
    Route::put('/{kelulusan}', [KelulusanController::class, 'update'])->name('update')->middleware('permission:kelulusan.edit');
    Route::delete('/{kelulusan}', [KelulusanController::class, 'destroy'])->name('destroy')->middleware('permission:kelulusan.delete');
    Route::get('/{kelulusan}/certificate', [KelulusanController::class, 'generateCertificate'])->name('certificate')->middleware('permission:kelulusan.certificate');
    Route::get('/{kelulusan}/certificate/download', [KelulusanController::class, 'downloadCertificate'])->name('certificate.download')->middleware('permission:kelulusan.certificate');
});

// Jadwal Pelajaran Management (Access: guru, admin, superadmin)
Route::middleware(['auth', 'verified', 'role:guru|admin|superadmin'])->prefix('admin/jadwal-pelajaran')->name('admin.jadwal-pelajaran.')->group(function () {
    // Import/Export routes (must be before resource routes)
    Route::get('/import', [App\Http\Controllers\JadwalPelajaranController::class, 'import'])->name('import');
    Route::post('/import', [App\Http\Controllers\JadwalPelajaranController::class, 'import'])->name('processImport')->middleware('throttle:10,1');
    Route::get('/export', [App\Http\Controllers\JadwalPelajaranController::class, 'export'])->name('export')->middleware('throttle:10,1');
    Route::get('/export/pdf', [App\Http\Controllers\JadwalPelajaranController::class, 'exportPdf'])->name('export.pdf')->middleware('throttle:10,1');
    Route::get('/export/json', [App\Http\Controllers\JadwalPelajaranController::class, 'exportJson'])->name('export.json')->middleware('throttle:10,1');
    Route::get('/export/xml', [App\Http\Controllers\JadwalPelajaranController::class, 'exportXml'])->name('export.xml')->middleware('throttle:10,1');

    // Calendar view
    Route::get('/calendar', [App\Http\Controllers\JadwalPelajaranController::class, 'calendar'])->name('calendar');

    // Check conflict endpoint
    Route::post('/check-conflict', [App\Http\Controllers\JadwalPelajaranController::class, 'checkConflict'])->name('check-conflict');

    // CRUD routes
    Route::get('/', [App\Http\Controllers\JadwalPelajaranController::class, 'index'])->name('index');
    Route::get('/create', [App\Http\Controllers\JadwalPelajaranController::class, 'create'])->name('create');
    Route::post('/', [App\Http\Controllers\JadwalPelajaranController::class, 'store'])->name('store');
    Route::get('/{jadwalPelajaran}', [App\Http\Controllers\JadwalPelajaranController::class, 'show'])->name('show');
    Route::get('/{jadwalPelajaran}/edit', [App\Http\Controllers\JadwalPelajaranController::class, 'edit'])->name('edit');
    Route::put('/{jadwalPelajaran}', [App\Http\Controllers\JadwalPelajaranController::class, 'update'])->name('update');
    Route::delete('/{jadwalPelajaran}', [App\Http\Controllers\JadwalPelajaranController::class, 'destroy'])->name('destroy');
});

// Jadwal Pelajaran Student Routes (Access: siswa) - View only
Route::middleware(['auth', 'verified', 'role:siswa'])->prefix('admin/jadwal-pelajaran')->name('admin.jadwal-pelajaran.')->group(function () {
    Route::get('/', [App\Http\Controllers\JadwalPelajaranController::class, 'index'])->name('index');
    Route::get('/calendar', [App\Http\Controllers\JadwalPelajaranController::class, 'calendar'])->name('calendar');
});
