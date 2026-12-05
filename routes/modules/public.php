<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InstagramController;
use App\Http\Controllers\KelulusanController;
use App\Http\Controllers\LocaleController;

// ========================================
// PUBLIC ROUTES (Landing Page & Public Features)
// ========================================

// Landing Page — Dynamic theme switching via DEFAULT_THEME env
// DEFAULT_THEME=telkom → SMK Telekomunikasi
// DEFAULT_THEME=maudu  → MA Unggulan Darul Ulum
Route::get('/', [\App\Http\Controllers\LandingController::class, 'index'])->name('landing');

// Direct theme routes (backward compatibility)
Route::get('/telkom', [\App\Http\Controllers\LandingController::class, 'telkom'])->name('landing.telkom');
Route::get('/maudu', [\App\Http\Controllers\LandingController::class, 'maudu'])->name('landing.maudu');

// Dynamic theme route — accessible for any registered theme
// e.g. /theme/maudu, /theme/telkom, or /new-theme-name
Route::get('/theme/{theme}', function (string $theme) {
    if (!in_array($theme, available_themes())) {
        abort(404, 'Theme tidak ditemukan.');
    }
    config(['app.theme_override' => $theme]);
    return app(\App\Http\Controllers\LandingController::class)->index();
})->name('landing.theme');

// Legacy Welcome Page (for reference)
Route::get('/welcome', function () {
    // Get menu data for header and footer
    $headerMenus = \App\Models\Page::where('is_menu', true)
        ->where('menu_position', 'header')
        ->whereNull('parent_id')
        ->orderBy('menu_sort_order')
        ->with('children')
        ->get();

    $footerMenus = \App\Models\Page::where('is_menu', true)
        ->where('menu_position', 'footer')
        ->whereNull('parent_id')
        ->orderBy('menu_sort_order')
        ->with('children')
        ->get();

    // Get Instagram posts for gallery section
    $instagramPosts = app(\App\Services\InstagramService::class)->getCachedPosts(6);

    return view('welcome', compact('headerMenus', 'footerMenus', 'instagramPosts')); // Legacy landing page
})->name('landing.welcome');

// Public graduation check
Route::get('/check-graduation', [KelulusanController::class, 'publicCheckStatus'])->name('public.graduation.check');
Route::post('/check-graduation', [KelulusanController::class, 'publicProcessCheck'])
    ->middleware('throttle:10,1') // Max 10 checks per minute
    ->name('public.graduation.check.process');

// Public kegiatan page (Instagram feed integration)
Route::get('/kegiatan', [InstagramController::class, 'index'])->name('public.kegiatan');
Route::get('/kegiatan/refresh', [InstagramController::class, 'refresh'])
    ->middleware('throttle:10,1') // Max 10 refreshes per minute
    ->name('public.kegiatan.refresh');
Route::get('/kegiatan/posts', [InstagramController::class, 'getPosts'])->name('public.kegiatan.posts');

// Custom pages example
Route::get('/custom-example', function () {
    return view('pages.custom-example');
})->name('public.custom.example');

// Locale & Internationalization Routes
Route::get('/locale/{locale}', [LocaleController::class, 'switchLocale'])->name('locale.switch');
Route::post('/currency/{currency}', [LocaleController::class, 'switchCurrency'])->name('currency.switch');
Route::post('/timezone', [LocaleController::class, 'switchTimezone'])->name('timezone.switch');

// Public Attendance Self-Service (no auth required)
Route::get('/absensi/saya', [\App\Http\Controllers\PublicAttendanceController::class, 'index'])->name('public.attendance.index');
Route::post('/absensi/saya', [\App\Http\Controllers\PublicAttendanceController::class, 'check'])
    ->middleware('throttle:attendance-pin') // Brute-force protection: 5/min per IP + 10/min per PIN + lockout 10 gagal
    ->name('public.attendance.check');
Route::post('/absensi/saya/logout', [\App\Http\Controllers\PublicAttendanceController::class, 'logout'])
    ->name('public.attendance.logout');

// Public Guest Book - Self Check-In (no auth required)
Route::prefix('guest-book')->name('guest-book.')->group(function () {
    Route::get('/', [\App\Http\Controllers\GuestBookController::class, 'publicForm'])->name('form');
    Route::post('/', [\App\Http\Controllers\GuestBookController::class, 'publicStore'])
        ->middleware('throttle:5,1') // Max 5 check-ins per minute (anti-spam)
        ->name('store');
    Route::get('/thank-you/{guest}', [\App\Http\Controllers\GuestBookController::class, 'publicThankYou'])->name('thank-you');
});

// ========================================
// OFFLINE MODE ROUTE (For Service Worker)
// ========================================

Route::get('/offline', function () {
    return view('offline');
})->name('offline');
