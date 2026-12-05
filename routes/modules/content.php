<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;

// Page Management (Access: admin, superadmin)
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])->prefix('admin/pages')->name('admin.pages.')->group(function () {
    // Page CRUD Routes
    Route::get('/', [PageController::class, 'admin'])->name('index');
    Route::get('/create', [PageController::class, 'create'])->name('create');
    Route::post('/', [PageController::class, 'store'])->name('store');
    Route::get('/{page}', [PageController::class, 'show'])->name('show');
    Route::get('/{page}/edit', [PageController::class, 'edit'])->name('edit');
    Route::put('/{page}', [PageController::class, 'update'])->name('update');
    Route::delete('/{page}', [PageController::class, 'destroy'])->name('destroy');

    // Page Image Upload (CKEditor)
    Route::post('/upload-image', [PageController::class, 'uploadImage'])
        ->middleware(['throttle:30,1']) // Max 30 image uploads per minute
        ->name('upload-image');

    // Page Additional Actions
    Route::post('/{page}/publish', [PageController::class, 'publish'])->name('publish');
    Route::post('/{page}/unpublish', [PageController::class, 'unpublish'])->name('unpublish');
    Route::post('/{page}/duplicate', [PageController::class, 'duplicate'])->name('duplicate');

    // Page Versioning Routes
    Route::get('/{page}/versions', [PageController::class, 'versions'])->name('versions');
    Route::post('/{page}/versions/{version}/restore', [PageController::class, 'restoreVersion'])->name('versions.restore');
    Route::get('/{page}/versions/{version1}/compare/{version2}', [PageController::class, 'compareVersions'])->name('versions.compare');
});

// Events Management (Access: admin, superadmin)
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])->prefix('admin/events')->name('admin.events.')->group(function () {
    Route::get('/', [App\Http\Controllers\EventController::class, 'index'])->name('index')->middleware('permission:events.view');
    Route::get('/create', [App\Http\Controllers\EventController::class, 'create'])->name('create')->middleware('permission:events.create');
    Route::post('/', [App\Http\Controllers\EventController::class, 'store'])->name('store')->middleware('permission:events.create');
    Route::get('/{event}', [App\Http\Controllers\EventController::class, 'show'])->name('show')->middleware('permission:events.view');
    Route::get('/{event}/edit', [App\Http\Controllers\EventController::class, 'edit'])->name('edit')->middleware('permission:events.edit');
    Route::put('/{event}', [App\Http\Controllers\EventController::class, 'update'])->name('update')->middleware('permission:events.edit');
    Route::delete('/{event}', [App\Http\Controllers\EventController::class, 'destroy'])->name('destroy')->middleware('permission:events.delete');
});

// Buku Tamu Management (Access: admin, superadmin, satpam, guru)
Route::middleware(['auth', 'verified', 'role:admin|superadmin|satpam|guru'])->prefix('admin/buku-tamu')->name('admin.buku-tamu.')->group(function () {
    Route::get('/', [App\Http\Controllers\GuestBookController::class, 'index'])->name('index');
    Route::get('/create', [App\Http\Controllers\GuestBookController::class, 'create'])->name('create');
    Route::post('/', [App\Http\Controllers\GuestBookController::class, 'store'])->name('store');
    Route::get('/export', [App\Http\Controllers\GuestBookController::class, 'export'])->middleware('throttle:10,1')->name('export');
    Route::get('/{guest}/print', [App\Http\Controllers\GuestBookController::class, 'printTicket'])->name('print');
    Route::get('/{guest}', [App\Http\Controllers\GuestBookController::class, 'show'])->name('show');
    Route::get('/{guest}/edit', [App\Http\Controllers\GuestBookController::class, 'edit'])->name('edit');
    Route::put('/{guest}', [App\Http\Controllers\GuestBookController::class, 'update'])->name('update');
    Route::delete('/{guest}', [App\Http\Controllers\GuestBookController::class, 'destroy'])->name('destroy');
    Route::post('/{guest}/checkout', [App\Http\Controllers\GuestBookController::class, 'checkout'])->name('checkout');
});

// Testimonials Management (Access: admin, superadmin)
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])->prefix('admin/testimonials')->name('admin.testimonials.')->group(function () {
    Route::get('/', [App\Http\Controllers\TestimonialController::class, 'index'])->name('index');
    Route::get('/{testimonial}', [App\Http\Controllers\TestimonialController::class, 'show'])->name('show');
    Route::post('/{testimonial}/approve', [App\Http\Controllers\TestimonialController::class, 'approve'])->name('approve');
    Route::post('/{testimonial}/reject', [App\Http\Controllers\TestimonialController::class, 'reject'])->name('reject');
    Route::post('/{testimonial}/toggle-featured', [App\Http\Controllers\TestimonialController::class, 'toggleFeatured'])->name('toggle-featured');
    Route::delete('/{testimonial}', [App\Http\Controllers\TestimonialController::class, 'destroy'])->name('destroy');
});

// Testimonial Links Management (Access: admin, superadmin)
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])->prefix('admin/testimonial-links')->name('admin.testimonial-links.')->group(function () {
    Route::get('/', [App\Http\Controllers\TestimonialLinkController::class, 'index'])->name('index');
    Route::get('/create', [App\Http\Controllers\TestimonialLinkController::class, 'create'])->name('create');
    Route::post('/', [App\Http\Controllers\TestimonialLinkController::class, 'store'])->name('store');
    Route::get('/{testimonialLink}/edit', [App\Http\Controllers\TestimonialLinkController::class, 'edit'])->name('edit');
    Route::put('/{testimonialLink}', [App\Http\Controllers\TestimonialLinkController::class, 'update'])->name('update');
    Route::post('/{testimonialLink}/toggle-active', [App\Http\Controllers\TestimonialLinkController::class, 'toggleActive'])->name('toggle-active');
    Route::delete('/{testimonialLink}', [App\Http\Controllers\TestimonialLinkController::class, 'destroy'])->name('destroy');
});

// Instagram Admin Management (Analytics & Account — Access: admin, superadmin)
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])->prefix('admin/instagram')->name('admin.instagram.')->group(function () {
    // Analytics routes
    Route::get('/analytics', [App\Http\Controllers\InstagramAnalyticsController::class, 'index'])->name('analytics');
    Route::get('/analytics/data', [App\Http\Controllers\InstagramAnalyticsController::class, 'getAnalyticsData'])->name('analytics.data');
    Route::get('/analytics/engagement', [App\Http\Controllers\InstagramAnalyticsController::class, 'getEngagementData'])->name('analytics.engagement');
    Route::post('/analytics/refresh', [App\Http\Controllers\InstagramAnalyticsController::class, 'refreshAnalytics'])->name('analytics.refresh');
    Route::get('/analytics/top-posts', [App\Http\Controllers\InstagramAnalyticsController::class, 'getTopPosts'])->name('analytics.top-posts');

    // Account Info routes
    Route::get('/account', [App\Http\Controllers\InstagramController::class, 'getAccountInfo'])->name('account');
    Route::get('/validate', [App\Http\Controllers\InstagramController::class, 'validateConnection'])->name('validate');
    Route::get('/posts', [App\Http\Controllers\InstagramController::class, 'getPosts'])->name('posts');
    Route::get('/refresh', [App\Http\Controllers\InstagramController::class, 'refresh'])->name('refresh');
});

// ========================================
// PUBLIC PAGE ROUTES (Must be last to avoid conflicts)
// ========================================

Route::get('/pages', [PageController::class, 'publicIndex'])->name('pages.public.index');
Route::get('/page/{slug}', [PageController::class, 'publicShow'])->name('pages.public.show');

// Seeder halaman statis (superadmin only — can modify data)
Route::get('/seed-static-pages', function () {
    $controller = new \App\Http\Controllers\LandingController();
    return $controller->createStaticPages();
})->middleware(['auth', 'role:superadmin'])->name('seed.static.pages');

// Berita / News Public Routes
Route::get('/berita', [\App\Http\Controllers\BeritaController::class, 'publicIndex'])->name('berita.public.index');
Route::get('/berita/{berita:slug}', [\App\Http\Controllers\BeritaController::class, 'publicShow'])->name('berita.public.show');

// Berita Admin CRUD
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])->prefix('admin/berita')->name('admin.berita.')->group(function () {
    Route::get('/', [\App\Http\Controllers\BeritaController::class, 'index'])->name('index')->middleware('permission:berita.view');
    Route::get('/create', [\App\Http\Controllers\BeritaController::class, 'create'])->name('create')->middleware('permission:berita.create');
    Route::post('/', [\App\Http\Controllers\BeritaController::class, 'store'])->name('store')->middleware('permission:berita.create');
    Route::post('/upload-image', [\App\Http\Controllers\BeritaController::class, 'uploadImage'])
        ->middleware(['permission:berita.create', 'throttle:30,1']) // Max 30 image uploads per minute
        ->name('upload-image');
    Route::get('/{berita}', [\App\Http\Controllers\BeritaController::class, 'show'])->name('show')->middleware('permission:berita.view');
    Route::get('/{berita}/edit', [\App\Http\Controllers\BeritaController::class, 'edit'])->name('edit')->middleware('permission:berita.edit');
    Route::put('/{berita}', [\App\Http\Controllers\BeritaController::class, 'update'])->name('update')->middleware('permission:berita.edit');
    Route::delete('/{berita}', [\App\Http\Controllers\BeritaController::class, 'destroy'])->name('destroy')->middleware('permission:berita.delete');
});

// Documentation Routes
Route::get('/docs/instagram-setup', function () {
    return view('docs.instagram-setup');
})->name('docs.instagram-setup');

// Testimonials (Public - No Login Required)
Route::get('/testimonial', [App\Http\Controllers\TestimonialController::class, 'create'])->name('testimonials.create');
Route::post('/testimonial', [App\Http\Controllers\TestimonialController::class, 'store'])
    ->middleware('throttle:5,1') // Max 5 testimonials per minute
    ->name('testimonials.store');

// Testimonial Links (Public with Token)
Route::get('/testimonial-link/{token}', [App\Http\Controllers\TestimonialLinkController::class, 'showPublic'])->name('testimonials.public');
Route::post('/testimonial-link/{token}', [App\Http\Controllers\TestimonialLinkController::class, 'storePublic'])
    ->middleware('throttle:5,1') // Max 5 testimonials per minute
    ->name('testimonials.public.store');
