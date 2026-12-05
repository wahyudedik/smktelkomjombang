<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OSISController;
use App\Http\Controllers\PublicOsisController;
use App\Http\Controllers\OsisElectionController;

// OSIS Management (Access: admin, superadmin, osis)
// `verified.email` = EnsureEmailIsVerified custom (menghormati is_verified_by_admin),
// bukan alias framework `verified` (hanya cek email_verified_at).
Route::middleware(['auth', 'verified.email', 'role:admin|superadmin|osis'])->prefix('admin/osis')->name('admin.osis.')->group(function () {
    Route::get('/', [OSISController::class, 'index'])->name('index')->middleware('permission:osis.view');

    // Calon Import/Export routes
    Route::get('/calon/import', [OSISController::class, 'importCalon'])->name('calon.import')->middleware('permission:osis.create');
    Route::get('/calon/import/template', [OSISController::class, 'downloadCalonTemplate'])->name('calon.downloadTemplate')->middleware('permission:osis.create');
    Route::post('/calon/import', [OSISController::class, 'processCalonImport'])->name('calon.processImport')->middleware(['permission:osis.create', 'throttle:10,1']);
    Route::get('/calon/export', [OSISController::class, 'exportCalon'])->name('calon.export')->middleware(['permission:osis.view', 'throttle:10,1']);

    Route::get('/calon', [OSISController::class, 'calonIndex'])->name('calon.index')->middleware('permission:osis.view');
    Route::get('/calon/create', [OSISController::class, 'createCalon'])->name('calon.create')->middleware('permission:osis.create');
    Route::post('/calon', [OSISController::class, 'storeCalon'])->name('calon.store')->middleware('permission:osis.create');
    Route::get('/calon/{calon}', [OSISController::class, 'showCalon'])->name('calon.show')->middleware('permission:osis.view');
    Route::get('/calon/{calon}/edit', [OSISController::class, 'editCalon'])->name('calon.edit')->middleware('permission:osis.edit');
    Route::put('/calon/{calon}', [OSISController::class, 'updateCalon'])->name('calon.update')->middleware('permission:osis.edit');
    Route::delete('/calon/{calon}', [OSISController::class, 'destroyCalon'])->name('calon.destroy')->middleware('permission:osis.delete');

    // Pemilih Import/Export routes (must be before {pemilih} routes)
    Route::get('/pemilih/import', [OSISController::class, 'importPemilih'])->name('pemilih.import')->middleware('permission:osis.create');
    Route::get('/pemilih/import/template', [OSISController::class, 'downloadPemilihTemplate'])->name('pemilih.downloadTemplate')->middleware('permission:osis.create');
    Route::post('/pemilih/import', [OSISController::class, 'processPemilihImport'])->name('pemilih.processImport')->middleware(['permission:osis.create', 'throttle:10,1']);
    Route::get('/pemilih/export', [OSISController::class, 'exportPemilih'])->name('pemilih.export')->middleware(['permission:osis.view', 'throttle:10,1']);

    Route::get('/pemilih', [OSISController::class, 'pemilihIndex'])->name('pemilih.index')->middleware('permission:osis.view');
    Route::get('/pemilih/create', [OSISController::class, 'createPemilih'])->name('pemilih.create')->middleware('permission:osis.create');
    Route::post('/pemilih', [OSISController::class, 'storePemilih'])->name('pemilih.store')->middleware('permission:osis.create');
    Route::post('/pemilih/generate-from-users', [OSISController::class, 'generatePemilihFromUsers'])
        ->middleware(['permission:osis.create', 'throttle:bulk']) // Max 5 generations per minute
        ->name('pemilih.generate-from-users');

    // Pemilih CRUD with model binding (must be after specific routes)
    Route::get('/pemilih/{pemilih}', [OSISController::class, 'showPemilih'])->name('pemilih.show')->middleware('permission:osis.view');
    Route::get('/pemilih/{pemilih}/edit', [OSISController::class, 'editPemilih'])->name('pemilih.edit')->middleware('permission:osis.edit');
    Route::put('/pemilih/{pemilih}', [OSISController::class, 'updatePemilih'])->name('pemilih.update')->middleware('permission:osis.edit');
    Route::delete('/pemilih/{pemilih}', [OSISController::class, 'destroyPemilih'])->name('pemilih.destroy')->middleware('permission:osis.delete');

    // Voting/vote/results routes are registered in the siswa group below (unique route names).
    // Admin group keeps only results exports, analytics, and teacher-view.
    Route::get('/results/export/pdf', [OSISController::class, 'exportVotingResultsPdf'])->name('results.export.pdf')->middleware('permission:osis.results');
    Route::get('/results/export/json', [OSISController::class, 'exportVotingResultsJson'])->name('results.export.json')->middleware('permission:osis.results');
    Route::get('/results/export/xml', [OSISController::class, 'exportVotingResultsXml'])->name('results.export.xml')->middleware('permission:osis.results');
    Route::get('/analytics', [OSISController::class, 'analytics'])->name('analytics')->middleware('permission:osis.view');
    Route::get('/teacher-view', [OSISController::class, 'teacherView'])->name('teacher-view')->middleware('permission:osis.view');

    // Election management (CRUD pemilihan) — sebelumnya hanya via CLI `osis:manage`.
    // Route statis (/elections, /elections/create) didaftarkan SEBELUM
    // route dengan parameter {election} agar tidak tertangkap wildcard.
    Route::get('/elections', [OsisElectionController::class, 'index'])
        ->name('elections.index')
        ->middleware('permission:osis.view');
    Route::get('/elections/create', [OsisElectionController::class, 'create'])
        ->name('elections.create')
        ->middleware('permission:osis.create');
    Route::post('/elections', [OsisElectionController::class, 'store'])
        ->name('elections.store')
        ->middleware('permission:osis.create');
    Route::get('/elections/{election}/edit', [OsisElectionController::class, 'edit'])
        ->name('elections.edit')
        ->middleware('permission:osis.edit');
    Route::put('/elections/{election}', [OsisElectionController::class, 'update'])
        ->name('elections.update')
        ->middleware('permission:osis.edit');
    Route::delete('/elections/{election}', [OsisElectionController::class, 'destroy'])
        ->name('elections.destroy')
        ->middleware('permission:osis.delete');
    Route::post('/elections/{election}/activate', [OsisElectionController::class, 'activate'])
        ->name('elections.activate')
        ->middleware('permission:osis.edit');
    Route::post('/elections/{election}/close', [OsisElectionController::class, 'close'])
        ->name('elections.close')
        ->middleware('permission:osis.edit');
    // Reset votes = operasi destruktif → throttle ekstra (max 10/menit)
    Route::post('/elections/{election}/reset', [OsisElectionController::class, 'resetVotes'])
        ->name('elections.reset')
        ->middleware(['permission:osis.edit', 'throttle:10,1']);
});

// OSIS Voting Routes (Access: siswa, guru) - Voting and Results
// `verified.email` = EnsureEmailIsVerified custom (menghormati is_verified_by_admin),
// bukan alias framework `verified` (hanya cek email_verified_at).
Route::middleware(['auth', 'verified.email', 'role:siswa|guru'])->prefix('admin/osis')->name('admin.osis.')->group(function () {
    Route::get('/voting', [OSISController::class, 'voting'])->name('voting');
    Route::post('/vote', [OSISController::class, 'processVote'])
        ->middleware('throttle:voting') // Max 5 votes per minute (anti-fraud)
        ->name('vote');
    Route::get('/results', [OSISController::class, 'results'])->name('results');
});

// E-OSIS Public Voting (TANPA login — verifikasi NIS/NISN siswa atau NIP guru)
// Hanya middleware web + throttle osis-public (10 req/menit/IP) untuk endpoint
// yang menerima input identifier; vote POST wajib session verifikasi (dicek di controller).
Route::prefix('osis')->name('osis.public.')->group(function () {
    Route::get('/', [PublicOsisController::class, 'index'])->name('landing');
    Route::post('/verify', [PublicOsisController::class, 'verify'])
        ->middleware('throttle:osis-public')
        ->name('verify');
    Route::get('/vote', [PublicOsisController::class, 'vote'])->name('vote');
    Route::post('/vote', [PublicOsisController::class, 'processVote'])
        ->middleware('throttle:osis-public')
        ->name('vote.store');
    Route::get('/thanks', [PublicOsisController::class, 'thanks'])->name('thanks');
    Route::get('/results', [PublicOsisController::class, 'results'])->name('results');
});
