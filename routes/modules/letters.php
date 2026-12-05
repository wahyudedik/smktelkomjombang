<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LetterInController;
use App\Http\Controllers\LetterOutController;
use App\Http\Controllers\LetterFormatController;
use App\Http\Controllers\LetterNumberSettingController;

// E-Surat Routes
Route::prefix('admin/surat')->name('admin.letters.')->middleware(['auth', 'verified'])->group(function () {
    // Surat Keluar
    Route::prefix('out')->name('out.')->group(function () {
        Route::get('/', [LetterOutController::class, 'index'])->name('index');
        Route::get('/create', [LetterOutController::class, 'create'])->name('create');
        Route::post('/', [LetterOutController::class, 'store'])->name('store')->middleware('throttle:20,1');

        // PENTING: route dengan segmen statis setelah `{letter}` (edit, edit-number, number)
        // WAJIB didaftarkan SEBELUM route `GET /{letter}` (show) agar tidak tertelan wildcard
        // bila kelak ada perubahan pada resolver route. Urutan ini juga menjaga konsistensi
        // dengan pola Laravel resource (statis dulu, dinamis kemudian).
        Route::get('/{letter}/edit', [LetterOutController::class, 'edit'])->name('edit');
        Route::put('/{letter}', [LetterOutController::class, 'update'])->name('update');
        Route::delete('/{letter}', [LetterOutController::class, 'destroy'])->name('destroy');

        // Edit nomor surat yang sudah di-generate (terpisah agar permission berbeda)
        Route::get('/{letter}/edit-number', [LetterOutController::class, 'editNumber'])->name('edit-number');
        Route::put('/{letter}/number', [LetterOutController::class, 'updateNumber'])->name('update-number');

        // R12: akses file scan via route ber-otorisasi (BUKAN asset('storage/...')).
        // WAJIB di atas `GET /{letter}` agar segmen statis `file` tidak tertelan wildcard.
        Route::get('/{letter}/file', [LetterOutController::class, 'showFile'])
            ->name('file')
            ->middleware('permission:surat.out.view');

        Route::get('/{letter}', [LetterOutController::class, 'show'])->name('show');
        Route::get('/{letter}/print', [LetterOutController::class, 'print'])->name('print');
        Route::get('/{letter}/upload', [LetterOutController::class, 'upload'])->name('upload');
        Route::post('/{letter}/upload', [LetterOutController::class, 'processUpload'])->name('upload.process');
    });

    // Surat Masuk
    Route::prefix('in')->name('in.')->group(function () {
        Route::get('/', [LetterInController::class, 'index'])->name('index');
        Route::get('/create', [LetterInController::class, 'create'])->name('create');
        Route::post('/', [LetterInController::class, 'store'])->name('store')->middleware('throttle:20,1');

        // PENTING: route statis `/{letter}/edit` + route PUT/DELETE `/{letter}` WAJIB
        // didaftarkan SEBELUM `GET /{letter}` (show) — sama seperti pola surat keluar
        // (Fase 2) agar tidak tertelan wildcard `{letter}`.
        Route::get('/{letter}/edit', [LetterInController::class, 'edit'])->name('edit');
        Route::put('/{letter}', [LetterInController::class, 'update'])->name('update');
        Route::delete('/{letter}', [LetterInController::class, 'destroy'])->name('destroy');

        // R12: akses file scan via route ber-otorisasi (WAJIB sebelum wildcard `{letter}`).
        Route::get('/{letter}/file', [LetterInController::class, 'showFile'])
            ->name('file')
            ->middleware('permission:surat.in.view');

        Route::get('/{letter}', [LetterInController::class, 'show'])->name('show');
    });

    // Setting & Reset Nomor Surat (permission:surat.settings — superadmin saja).
    // Didaftarkan SEBELUM `Route::resource('formats')` agar URI statis `settings`
    // tidak pernah tertelan wildcard format (dan tidak bergantung pada wildcard
    // `out/{letter}` karena prefix-nya berbeda).
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [LetterNumberSettingController::class, 'index'])->name('index');
        Route::get('/reset', [LetterNumberSettingController::class, 'resetForm'])->name('reset-form');
        Route::post('/reset', [LetterNumberSettingController::class, 'reset'])
            ->name('reset')
            ->middleware('throttle:10,1');
    });

    // Format Surat (Admin Only)
    // `except(['show'])`: LetterFormatController TIDAK punya method show(), sehingga
    // GET admin/surat/formats/{format} sebelumnya menunjuk method yang tidak ada (500).
    // Detail format tidak dibutuhkan karena halaman edit sudah menampilkan seluruh isi
    // format + editor segmen. Menghapus route ini paling minimal dan tidak menambah kode.
    Route::resource('formats', LetterFormatController::class)->except(['show']);
});
