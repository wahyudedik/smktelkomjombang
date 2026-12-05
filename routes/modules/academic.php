<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SaranaController;
use App\Http\Controllers\SarprasController;
use App\Http\Controllers\SaranaReportController;

// Sarpras Management (Access: sarpras, admin, superadmin)
Route::middleware(['auth', 'verified', 'role:sarpras|admin|superadmin'])->prefix('admin/sarpras')->name('admin.sarpras.')->group(function () {
    Route::get('/', [SarprasController::class, 'index'])->name('index');
    // Overview laporan inventaris (SarprasController::reports). URI & nama harus unik:
    // sebelumnya memakai '/reports' + name('reports') yang sama dengan SaranaReportController
    // di baris 76, sehingga route ini tertimpa penuh oleh RouteCollection::add().
    Route::get('/reports/overview', [SarprasController::class, 'reports'])->name('reports.overview');

    // Kategori Management
    Route::get('/kategori', [SarprasController::class, 'kategoriIndex'])->name('kategori.index');
    Route::get('/kategori/create', [SarprasController::class, 'createKategori'])->name('kategori.create');
    Route::post('/kategori', [SarprasController::class, 'storeKategori'])->name('kategori.store');
    Route::get('/kategori/{kategori}/edit', [SarprasController::class, 'editKategori'])->name('kategori.edit');
    Route::put('/kategori/{kategori}', [SarprasController::class, 'updateKategori'])->name('kategori.update');
    Route::delete('/kategori/{kategori}', [SarprasController::class, 'destroyKategori'])->name('kategori.destroy');

    // Barang Management
    Route::get('/barang', [SarprasController::class, 'barangIndex'])->name('barang.index');
    Route::get('/barang/create', [SarprasController::class, 'createBarang'])->name('barang.create');
    Route::post('/barang', [SarprasController::class, 'storeBarang'])->name('barang.store');

    // Barang Import/Export (must be before {barang} routes to avoid conflicts)
    Route::get('/barang/import', [SarprasController::class, 'importBarang'])->name('barang.import');
    Route::get('/barang/import/template', [SarprasController::class, 'downloadBarangTemplate'])->name('barang.downloadTemplate');
    Route::post('/barang/import', [SarprasController::class, 'processBarangImport'])->name('barang.processImport')->middleware('throttle:10,1'); // Max 10 imports per minute
    Route::get('/barang/export', [SarprasController::class, 'exportBarang'])->name('barang.export')->middleware('throttle:10,1');
    Route::get('/barang/export/pdf', [SarprasController::class, 'exportBarangPdf'])->name('barang.export.pdf')->middleware('throttle:10,1');
    Route::get('/barang/export/json', [SarprasController::class, 'exportBarangJson'])->name('barang.export.json')->middleware('throttle:10,1');
    Route::get('/barang/export/xml', [SarprasController::class, 'exportBarangXml'])->name('barang.export.xml')->middleware('throttle:10,1');

    // Barang CRUD with model binding (must be after specific routes)
    Route::get('/barang/{barang}', [SarprasController::class, 'showBarang'])->name('barang.show');
    Route::get('/barang/{barang}/edit', [SarprasController::class, 'editBarang'])->name('barang.edit');
    Route::put('/barang/{barang}', [SarprasController::class, 'updateBarang'])->name('barang.update');
    Route::delete('/barang/{barang}', [SarprasController::class, 'destroyBarang'])->name('barang.destroy');

    // Ruang Management
    Route::get('/ruang', [SarprasController::class, 'ruangIndex'])->name('ruang.index');
    Route::get('/ruang/create', [SarprasController::class, 'createRuang'])->name('ruang.create');
    Route::post('/ruang', [SarprasController::class, 'storeRuang'])->name('ruang.store');
    Route::get('/ruang/{ruang}', [SarprasController::class, 'showRuang'])->name('ruang.show');
    Route::get('/ruang/{ruang}/edit', [SarprasController::class, 'editRuang'])->name('ruang.edit');
    Route::put('/ruang/{ruang}', [SarprasController::class, 'updateRuang'])->name('ruang.update');
    Route::delete('/ruang/{ruang}', [SarprasController::class, 'destroyRuang'])->name('ruang.destroy');

    // Maintenance Management
    Route::get('/maintenance', [SarprasController::class, 'maintenanceIndex'])->name('maintenance.index');
    Route::get('/maintenance/create', [SarprasController::class, 'createMaintenance'])->name('maintenance.create');
    Route::post('/maintenance', [SarprasController::class, 'storeMaintenance'])->name('maintenance.store');
    Route::get('/maintenance/{maintenance}', [SarprasController::class, 'showMaintenance'])->name('maintenance.show');
    Route::get('/maintenance/{maintenance}/edit', [SarprasController::class, 'editMaintenance'])->name('maintenance.edit');
    Route::put('/maintenance/{maintenance}', [SarprasController::class, 'updateMaintenance'])->name('maintenance.update');
    Route::delete('/maintenance/{maintenance}', [SarprasController::class, 'destroyMaintenance'])->name('maintenance.destroy');

    // Sarana Management
    Route::get('/sarana', [SaranaController::class, 'index'])->name('sarana.index');
    Route::get('/sarana/create', [SaranaController::class, 'create'])->name('sarana.create');
    Route::post('/sarana', [SaranaController::class, 'store'])->name('sarana.store');
    Route::get('/sarana/get-barang-by-ruang', [SaranaController::class, 'getBarangByRuang'])->name('sarana.getBarangByRuang');
    Route::get('/sarana/export-excel', [SaranaController::class, 'exportExcel'])->name('sarana.exportExcel')->middleware('throttle:10,1');
    Route::get('/sarana/download-template', [SaranaController::class, 'downloadTemplate'])->name('sarana.downloadTemplate');
    Route::post('/sarana/import-excel', [SaranaController::class, 'importExcel'])
        ->middleware('throttle:10,1') // Max 10 imports per minute
        ->name('sarana.importExcel');
    Route::get('/sarana/{sarana}', [SaranaController::class, 'show'])->name('sarana.show');
    Route::get('/sarana/{sarana}/edit', [SaranaController::class, 'edit'])->name('sarana.edit');
    Route::put('/sarana/{sarana}', [SaranaController::class, 'update'])->name('sarana.update');
    Route::delete('/sarana/{sarana}', [SaranaController::class, 'destroy'])->name('sarana.destroy');
    Route::get('/sarana/{sarana}/print-invoice', [SaranaController::class, 'printInvoice'])->name('sarana.printInvoice');

    // Reports
    Route::get('/reports', [SaranaReportController::class, 'index'])->name('reports');
    Route::get('/reports/export-pdf', [SaranaReportController::class, 'exportPdf'])->name('reports.exportPdf');
});

// Barcode Routes
Route::get('/barcode/{code}', [SarprasController::class, 'generateBarcode'])->name('sarpras.barcode');
Route::get('/qrcode/{code}', [SarprasController::class, 'generateQRCode'])->name('sarpras.qrcode');

// Additional Barcode Routes (for authenticated users)
Route::middleware(['auth', 'verified', 'role:sarpras'])->prefix('admin/sarpras')->name('admin.sarpras.')->group(function () {
    Route::post('/barcode/generate-all', [SarprasController::class, 'generateAllBarcodes'])
        ->middleware('throttle:bulk') // Max 5 bulk generations per minute
        ->name('barcode.generate-all');
    Route::get('/barcode/print/{barang}', [SarprasController::class, 'printBarcode'])->name('barcode.print');
    Route::post('/barcode/bulk-print', [SarprasController::class, 'bulkPrintBarcodes'])
        ->middleware('throttle:10,1') // Max 10 bulk prints per minute
        ->name('barcode.bulk-print');
    Route::get('/barcode/scan', [SarprasController::class, 'showScanPage'])->name('barcode.scan');
    Route::post('/barcode/scan', [SarprasController::class, 'processScan'])->name('barcode.scan.process');
});
