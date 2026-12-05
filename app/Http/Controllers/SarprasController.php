<?php

namespace App\Http\Controllers;

use App\Models\KategoriSarpras;
use App\Models\Barang;
use App\Models\Ruang;
use App\Models\Maintenance;
use App\Services\ContentSanitizer;
use App\Services\Sarpras\SarprasBarcodeService;
use App\Services\Sarpras\SarprasReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\BarangImport;
use App\Exports\BarangExport;
use Barryvdh\DomPDF\Facade\Pdf;

class SarprasController extends Controller
{
    /**
     * Display the Sarpras dashboard.
     */
    public function index()
    {
        $reportService = app(SarprasReportService::class);

        // Performance: cache dashboard stats for 5 minutes to avoid repeated heavy queries
        // (cache key & TTL tidak berubah)
        $stats = cache()->remember('sarpras_dashboard_stats', 300, function () use ($reportService) {
            return $reportService->dashboardStats();
        });

        // Recent data doesn't need heavy caching (small result set, limit 5)
        $recent_maintenance = $reportService->recentMaintenance();

        $recent_sarana = $reportService->recentSarana();

        return view('sarpras.dashboard', compact('stats', 'recent_maintenance', 'recent_sarana'));
    }

    // ==================== KATEGORI MANAGEMENT ====================

    /**
     * Display a listing of categories.
     */
    public function kategoriIndex(Request $request)
    {
        $query = KategoriSarpras::query();

        // Filter by status
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_kategori', 'like', "%{$search}%")
                    ->orWhere('kode_kategori', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        $kategoris = $query->withCount('barang')
            ->orderBy('sort_order')
            ->orderBy('nama_kategori')
            ->paginate(15);

        return view('sarpras.kategori.index', compact('kategoris'));
    }

    /**
     * Show the form for creating a new category.
     */
    public function createKategori()
    {
        return view('sarpras.kategori.create');
    }

    /**
     * Store a newly created category.
     */
    public function storeKategori(Request $request)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'kode_kategori' => 'required|string|max:50|unique:kategori_sarpras',
            'deskripsi' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $data = $request->all();
        $data['is_active'] = $request->has('is_active');

        // Sanitize input data
        $sanitizer = app(ContentSanitizer::class);
        $data['nama_kategori'] = $sanitizer->sanitizeText($data['nama_kategori']);
        $data['deskripsi'] = $sanitizer->sanitizeSimple($data['deskripsi'] ?? '');

        KategoriSarpras::create($data);
        cache()->forget('sarpras_dashboard_stats');

        return redirect()->route('admin.sarpras.kategori.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified category.
     */
    public function editKategori(KategoriSarpras $kategori)
    {
        return view('sarpras.kategori.edit', compact('kategori'));
    }

    /**
     * Update the specified category.
     */
    public function updateKategori(Request $request, KategoriSarpras $kategori)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'kode_kategori' => 'required|string|max:50|unique:kategori_sarpras,kode_kategori,' . $kategori->id,
            'deskripsi' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $data = $request->all();
        $data['is_active'] = $request->has('is_active');

        // Sanitize input data
        $sanitizer = app(ContentSanitizer::class);
        $data['nama_kategori'] = $sanitizer->sanitizeText($data['nama_kategori']);
        $data['deskripsi'] = $sanitizer->sanitizeSimple($data['deskripsi'] ?? '');

        $kategori->update($data);
        cache()->forget('sarpras_dashboard_stats');

        return redirect()->route('admin.sarpras.kategori.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    /**
     * Remove the specified category.
     */
    public function destroyKategori(KategoriSarpras $kategori)
    {
        if ($kategori->barang()->count() > 0) {
            return redirect()->route('admin.sarpras.kategori.index')
                ->with('error', 'Tidak dapat menghapus kategori yang memiliki barang.');
        }

        $kategori->delete();

        return redirect()->route('admin.sarpras.kategori.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    // ==================== BARANG MANAGEMENT ====================

    /**
     * Display a listing of barang.
     */
    public function barangIndex(Request $request)
    {
        $query = Barang::with(['kategori', 'ruang']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by condition (lebih robust: check filled)
        if ($request->filled('kondisi')) {
            $query->where('kondisi', $request->kondisi);
        }

        // Filter by category (handle both 'kategori' and 'kategori_id' for compatibility)
        if ($request->filled('kategori') || $request->filled('kategori_id')) {
            $kategoriId = $request->filled('kategori') ? $request->kategori : $request->kategori_id;
            if ($kategoriId !== '') {
                $query->where('kategori_id', $kategoriId);
            }
        }

        // Filter by room
        if ($request->filled('ruang_id')) {
            $query->where('ruang_id', $request->ruang_id);
        }

        // Search (lebih robust: check filled dan trim)
        if ($request->filled('search')) {
            $search = trim($request->search);
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_barang', 'like', "%{$search}%")
                        ->orWhere('kode_barang', 'like', "%{$search}%")
                        ->orWhere('merk', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%");
                });
            }
        }

        // Handle AJAX request for all data (e.g., for bulk print modal)
        if ($request->ajax() || $request->wantsJson()) {
            if ($request->input('per_page') === 'all') {
                $barangs = $query->orderBy('nama_barang')->get();
                return response()->json([
                    'success' => true,
                    'data' => $barangs->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'nama_barang' => $item->nama_barang,
                            'kode_barang' => $item->kode_barang,
                            'kategori' => $item->kategori ? $item->kategori->nama_kategori : null,
                            'ruang' => $item->ruang ? $item->ruang->nama_ruang : null,
                        ];
                    })
                ]);
            }
        }

        $barangs = $query->orderBy('nama_barang')->paginate(15)->withQueryString(); // Preserve query string saat pagination
        $kategoris = KategoriSarpras::active()->ordered()->get();
        $ruangs = Ruang::active()->orderBy('nama_ruang')->get();

        return view('sarpras.barang.index', compact('barangs', 'kategoris', 'ruangs'));
    }

    /**
     * Show the form for creating a new barang.
     */
    public function createBarang()
    {
        $kategoris = KategoriSarpras::active()->ordered()->get();
        $ruangs = Ruang::active()->orderBy('nama_ruang')->get();

        return view('sarpras.barang.create', compact('kategoris', 'ruangs'));
    }

    /**
     * Store a newly created barang.
     */
    public function storeBarang(Request $request)
    {
        $request->validate([
            'kode_barang' => 'required|string|max:50|unique:barang',
            'nama_barang' => 'required|string|max:255',
            'kategori_id' => 'required|exists:kategori_sarpras,id',
            'merk' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'serial_number' => 'nullable|string|max:100',
            'harga_beli' => 'nullable|numeric|min:0',
            'tanggal_pembelian' => 'nullable|date',
            'sumber_dana' => 'nullable|string|max:100',
            'kondisi' => 'required|in:baik,rusak,hilang',
            'ruang_id' => 'nullable|exists:ruang,id',
            'status' => 'required|in:tersedia,dipinjam,rusak,hilang',
            'catatan' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $data = $request->all();

        // Sanitize input data
        $sanitizer = app(ContentSanitizer::class);
        $data['nama_barang'] = $sanitizer->sanitizeText($data['nama_barang']);
        $data['deskripsi'] = $sanitizer->sanitizeSimple($data['deskripsi'] ?? '');
        $data['merk'] = $sanitizer->sanitizeText($data['merk'] ?? '');
        $data['model'] = $sanitizer->sanitizeText($data['model'] ?? '');
        $data['catatan'] = $sanitizer->sanitizeSimple($data['catatan'] ?? '');

        // Handle photo upload - move to public storage
        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('barang', 'public');
        }

        // Handle is_active checkbox
        $data['is_active'] = $request->has('is_active') && $request->is_active == '1';

        Barang::create($data);
        cache()->forget('sarpras_dashboard_stats');

        return redirect()->route('admin.sarpras.barang.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    /**
     * Display the specified barang.
     */
    public function showBarang(Barang $barang)
    {
        $barang->load(['kategori', 'ruang', 'maintenance.user', 'sarana.ruang', 'sarana.barang']);
        return view('sarpras.barang.show', compact('barang'));
    }

    /**
     * Show the form for editing the specified barang.
     */
    public function editBarang(Barang $barang)
    {
        $kategoris = KategoriSarpras::active()->ordered()->get();
        $ruangs = Ruang::active()->orderBy('nama_ruang')->get();

        return view('sarpras.barang.edit', compact('barang', 'kategoris', 'ruangs'));
    }

    /**
     * Update the specified barang.
     */
    public function updateBarang(Request $request, Barang $barang)
    {
        $request->validate([
            'kode_barang' => 'required|string|max:50|unique:barang,kode_barang,' . $barang->id,
            'nama_barang' => 'required|string|max:255',
            'kategori_id' => 'required|exists:kategori_sarpras,id',
            'merk' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'serial_number' => 'nullable|string|max:100',
            'harga_beli' => 'nullable|numeric|min:0',
            'tanggal_pembelian' => 'nullable|date',
            'sumber_dana' => 'nullable|string|max:100',
            'kondisi' => 'required|in:baik,rusak,hilang',
            'ruang_id' => 'nullable|exists:ruang,id',
            'status' => 'required|in:tersedia,dipinjam,rusak,hilang',
            'catatan' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $data = $request->all();

        // Sanitize input data
        $sanitizer = app(ContentSanitizer::class);
        $data['nama_barang'] = $sanitizer->sanitizeText($data['nama_barang']);
        $data['deskripsi'] = $sanitizer->sanitizeSimple($data['deskripsi'] ?? '');
        $data['merk'] = $sanitizer->sanitizeText($data['merk'] ?? '');
        $data['model'] = $sanitizer->sanitizeText($data['model'] ?? '');
        $data['catatan'] = $sanitizer->sanitizeSimple($data['catatan'] ?? '');

        // Handle photo upload - move to public storage
        if ($request->hasFile('foto')) {
            // Delete old photo
            if ($barang->foto) {
                Storage::disk('public')->delete($barang->foto);
            }
            $data['foto'] = $request->file('foto')->store('barang', 'public');
        }

        // Handle is_active checkbox
        $data['is_active'] = $request->has('is_active') && $request->is_active == '1';

        $barang->update($data);
        cache()->forget('sarpras_dashboard_stats');

        return redirect()->route('admin.sarpras.barang.index')
            ->with('success', 'Barang berhasil diperbarui.');
    }

    /**
     * Remove the specified barang.
     */
    public function destroyBarang(Barang $barang)
    {
        // Delete photo
        if ($barang->foto) {
            Storage::disk('public')->delete($barang->foto);
        }

        $barang->delete();
        cache()->forget('sarpras_dashboard_stats');

        return redirect()->route('admin.sarpras.barang.index')
            ->with('success', 'Barang berhasil dihapus.');
    }

    // ==================== RUANG MANAGEMENT ====================

    /**
     * Display a listing of ruang.
     */
    public function ruangIndex(Request $request)
    {
        $query = Ruang::query();

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by condition
        if ($request->filled('kondisi')) {
            $query->where('kondisi', $request->kondisi);
        }

        // Filter by type
        if ($request->filled('jenis_ruang')) {
            $query->where('jenis_ruang', $request->jenis_ruang);
        }

        // Filter by building
        if ($request->filled('gedung')) {
            $query->where('gedung', $request->gedung);
        }

        // Search (lebih robust: check filled dan trim)
        if ($request->filled('search')) {
            $search = trim($request->search);
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_ruang', 'like', "%{$search}%")
                        ->orWhere('kode_ruang', 'like', "%{$search}%")
                        ->orWhere('gedung', 'like', "%{$search}%");
                });
            }
        }

        $ruangs = $query->withCount('barang')
            ->orderBy('nama_ruang')
            ->paginate(15)
            ->withQueryString(); // Preserve query string saat pagination

        return view('sarpras.ruang.index', compact('ruangs'));
    }

    /**
     * Show the form for creating a new ruang.
     */
    public function createRuang()
    {
        return view('sarpras.ruang.create');
    }

    /**
     * Store a newly created ruang.
     */
    public function storeRuang(Request $request)
    {
        $request->validate([
            'kode_ruang' => 'required|string|max:50|unique:ruang',
            'nama_ruang' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'jenis_ruang' => 'required|string|max:100',
            'luas_ruang' => 'nullable|numeric|min:0',
            'kapasitas' => 'nullable|integer|min:0',
            'lantai' => 'nullable|string|max:50',
            'gedung' => 'nullable|string|max:100',
            'kondisi' => 'required|in:baik,rusak,renovasi',
            'status' => 'required|in:aktif,tidak_aktif,renovasi',
            'fasilitas' => 'nullable|string',
            'catatan' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $data = $request->all();

        // Handle checkbox value
        $data['is_active'] = $request->has('is_active') && $request->is_active == '1';

        // Sanitize input data
        $data['nama_ruang'] = strip_tags($data['nama_ruang']);
        $data['deskripsi'] = strip_tags($data['deskripsi'] ?? '');
        $data['catatan'] = strip_tags($data['catatan'] ?? '');

        // Convert fasilitas string to array
        if ($request->filled('fasilitas')) {
            $data['fasilitas'] = array_map('trim', explode(',', $request->fasilitas));
        } else {
            $data['fasilitas'] = [];
        }

        // Handle photo upload - move to public storage
        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('ruang', 'public');
        }

        Ruang::create($data);
        cache()->forget('sarpras_dashboard_stats');

        return redirect()->route('admin.sarpras.ruang.index')
            ->with('success', 'Ruang berhasil ditambahkan.');
    }

    /**
     * Display the specified ruang.
     */
    public function showRuang(Ruang $ruang)
    {
        $ruang->load(['barang.kategori', 'maintenance.user', 'sarana.barang.kategori']);
        return view('sarpras.ruang.show', compact('ruang'));
    }

    /**
     * Show the form for editing the specified ruang.
     */
    public function editRuang(Ruang $ruang)
    {
        return view('sarpras.ruang.edit', compact('ruang'));
    }

    /**
     * Update the specified ruang.
     */
    public function updateRuang(Request $request, Ruang $ruang)
    {
        $request->validate([
            'kode_ruang' => 'required|string|max:50|unique:ruang,kode_ruang,' . $ruang->id,
            'nama_ruang' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'jenis_ruang' => 'required|string|max:100',
            'luas_ruang' => 'nullable|numeric|min:0',
            'kapasitas' => 'nullable|integer|min:0',
            'lantai' => 'nullable|string|max:50',
            'gedung' => 'nullable|string|max:100',
            'kondisi' => 'required|in:baik,rusak,renovasi',
            'status' => 'required|in:aktif,tidak_aktif,renovasi',
            'fasilitas' => 'nullable|string',
            'catatan' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $data = $request->all();

        // Handle checkbox value
        $data['is_active'] = $request->has('is_active') && $request->is_active == '1';

        // Sanitize input data
        $data['nama_ruang'] = strip_tags($data['nama_ruang']);
        $data['deskripsi'] = strip_tags($data['deskripsi'] ?? '');
        $data['catatan'] = strip_tags($data['catatan'] ?? '');

        // Convert fasilitas string to array
        if ($request->filled('fasilitas')) {
            $data['fasilitas'] = array_map('trim', explode(',', $request->fasilitas));
        } else {
            $data['fasilitas'] = [];
        }

        // Handle photo upload - move to public storage
        if ($request->hasFile('foto')) {
            // Delete old photo
            if ($ruang->foto) {
                Storage::disk('public')->delete($ruang->foto);
            }
            $data['foto'] = $request->file('foto')->store('ruang', 'public');
        }

        $ruang->update($data);
        cache()->forget('sarpras_dashboard_stats');

        return redirect()->route('admin.sarpras.ruang.index')
            ->with('success', 'Ruang berhasil diperbarui.');
    }

    /**
     * Remove the specified ruang.
     */
    public function destroyRuang(Ruang $ruang)
    {
        // Delete photo
        if ($ruang->foto) {
            Storage::disk('public')->delete($ruang->foto);
        }

        $ruang->delete();
        cache()->forget('sarpras_dashboard_stats');

        return redirect()->route('admin.sarpras.ruang.index')
            ->with('success', 'Ruang berhasil dihapus.');
    }

    // ==================== MAINTENANCE MANAGEMENT ====================

    /**
     * Display a listing of maintenance.
     */
    public function maintenanceIndex(Request $request)
    {
        $query = Maintenance::with(['user', 'barang', 'ruang']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->filled('jenis_maintenance')) {
            $query->where('jenis_maintenance', $request->jenis_maintenance);
        }

        // Filter by item type
        if ($request->filled('jenis_item')) {
            $query->where('jenis_item', $request->jenis_item);
        }

        // Filter by technician
        if ($request->filled('teknisi')) {
            $query->where('teknisi', $request->teknisi);
        }

        // Filter by date range
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->dateRange($request->start_date, $request->end_date);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('kode_maintenance', 'like', "%{$search}%")
                    ->orWhere('teknisi', 'like', "%{$search}%")
                    ->orWhere('deskripsi_masalah', 'like', "%{$search}%");
            });
        }

        $maintenances = $query->orderBy('tanggal_maintenance', 'desc')->paginate(15);

        return view('sarpras.maintenance.index', compact('maintenances'));
    }

    /**
     * Show the form for creating a new maintenance.
     */
    public function createMaintenance()
    {
        $barangs = Barang::active()->orderBy('nama_barang')->get();
        $ruangs = Ruang::active()->orderBy('nama_ruang')->get();

        return view('sarpras.maintenance.create', compact('barangs', 'ruangs'));
    }

    /**
     * Store a newly created maintenance.
     */
    public function storeMaintenance(Request $request)
    {
        $request->validate([
            'jenis_item' => 'required|in:barang,ruang',
            'item_id' => 'required|integer',
            'jenis_maintenance' => 'required|in:rutin,perbaikan,pembersihan,inspeksi',
            'deskripsi_masalah' => 'nullable|string',
            'tindakan_perbaikan' => 'nullable|string',
            'tanggal_maintenance' => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_maintenance',
            'status' => 'required|in:dijadwalkan,sedang_dikerjakan,dalam_proses,selesai,dibatalkan',
            'biaya' => 'nullable|numeric|min:0',
            'teknisi' => 'nullable|string|max:100',
            'catatan' => 'nullable|string',
            'foto_sebelum' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'foto_sesudah' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data = $request->all();
        $data['user_id'] = Auth::id();
        $data['kode_maintenance'] = 'MTN-' . strtoupper(Str::random(8));

        // Handle photo uploads
        if ($request->hasFile('foto_sebelum')) {
            $data['foto_sebelum'] = $request->file('foto_sebelum')->store('maintenance', 'public');
        }

        if ($request->hasFile('foto_sesudah')) {
            $data['foto_sesudah'] = $request->file('foto_sesudah')->store('maintenance', 'public');
        }

        Maintenance::create($data);
        cache()->forget('sarpras_dashboard_stats');

        return redirect()->route('admin.sarpras.maintenance.index')
            ->with('success', 'Maintenance berhasil ditambahkan.');
    }

    /**
     * Display the specified maintenance.
     */
    public function showMaintenance(Maintenance $maintenance)
    {
        $maintenance->load(['user', 'barang', 'ruang']);
        return view('sarpras.maintenance.show', compact('maintenance'));
    }

    /**
     * Show the form for editing the specified maintenance.
     */
    public function editMaintenance(Maintenance $maintenance)
    {
        $barangs = Barang::active()->orderBy('nama_barang')->get();
        $ruangs = Ruang::active()->orderBy('nama_ruang')->get();

        return view('sarpras.maintenance.edit', compact('maintenance', 'barangs', 'ruangs'));
    }

    /**
     * Update the specified maintenance.
     */
    public function updateMaintenance(Request $request, Maintenance $maintenance)
    {
        $request->validate([
            'jenis_item' => 'required|in:barang,ruang',
            'item_id' => 'required|integer',
            'jenis_maintenance' => 'required|in:rutin,perbaikan,pembersihan,inspeksi',
            'deskripsi_masalah' => 'nullable|string',
            'tindakan_perbaikan' => 'nullable|string',
            'tanggal_maintenance' => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_maintenance',
            'status' => 'required|in:dijadwalkan,sedang_dikerjakan,dalam_proses,selesai,dibatalkan',
            'biaya' => 'nullable|numeric|min:0',
            'teknisi' => 'nullable|string|max:100',
            'catatan' => 'nullable|string',
            'foto_sebelum' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'foto_sesudah' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data = $request->all();

        // Handle photo uploads
        if ($request->hasFile('foto_sebelum')) {
            // Delete old photo
            if ($maintenance->foto_sebelum) {
                Storage::disk('public')->delete($maintenance->foto_sebelum);
            }
            $data['foto_sebelum'] = $request->file('foto_sebelum')->store('maintenance', 'public');
        }

        if ($request->hasFile('foto_sesudah')) {
            // Delete old photo
            if ($maintenance->foto_sesudah) {
                Storage::disk('public')->delete($maintenance->foto_sesudah);
            }
            $data['foto_sesudah'] = $request->file('foto_sesudah')->store('maintenance', 'public');
        }

        $maintenance->update($data);
        cache()->forget('sarpras_dashboard_stats');

        return redirect()->route('admin.sarpras.maintenance.index')
            ->with('success', 'Maintenance berhasil diperbarui.');
    }

    /**
     * Remove the specified maintenance.
     */
    public function destroyMaintenance(Maintenance $maintenance)
    {
        // Delete photos
        if ($maintenance->foto_sebelum) {
            Storage::disk('public')->delete($maintenance->foto_sebelum);
        }
        if ($maintenance->foto_sesudah) {
            Storage::disk('public')->delete($maintenance->foto_sesudah);
        }

        $maintenance->delete();
        cache()->forget('sarpras_dashboard_stats');

        return redirect()->route('admin.sarpras.maintenance.index')
            ->with('success', 'Maintenance berhasil dihapus.');
    }

    // ==================== REPORTS ====================

    /**
     * Display inventory reports.
     */
    public function reports()
    {
        $data = app(SarprasReportService::class)->reportsData();

        $stats = $data['stats'];
        $kategori_stats = $data['kategori_stats'];
        $maintenance_by_month = $data['maintenance_by_month'];
        $analytics = $data['analytics'];

        return view('sarpras.reports', compact('stats', 'kategori_stats', 'maintenance_by_month', 'analytics'));
    }

    // ==================== BARCODE SYSTEM ====================

    /**
     * Generate barcode image.
     */
    public function generateBarcode($code)
    {
        try {
            $barcodeBinary = app(SarprasBarcodeService::class)->generateBarcodePng($code);

            return response($barcodeBinary)
                ->header('Content-Type', 'image/png')
                ->header('Cache-Control', 'public, max-age=31536000');
        } catch (\Exception $e) {
            Log::error('Barcode generation failed: ' . $e->getMessage());

            // Return a simple error image
            return response()->view('errors.barcode-error', ['message' => 'Barcode generation failed'], 500);
        }
    }

    /**
     * Generate QR code image.
     */
    public function generateQRCode($code)
    {
        try {
            $qrCodeBinary = app(SarprasBarcodeService::class)->generateQrCodePng($code);

            return response($qrCodeBinary)
                ->header('Content-Type', 'image/png')
                ->header('Cache-Control', 'public, max-age=31536000');
        } catch (\Exception $e) {
            Log::error('QR Code generation failed: ' . $e->getMessage());

            // Return a simple error image
            return response()->view('errors.barcode-error', ['message' => 'QR Code generation failed'], 500);
        }
    }

    /**
     * Show barcode/QR code scan page.
     */
    public function showScanPage()
    {
        return view('sarpras.scan-barcode');
    }

    /**
     * Process barcode/QR code scan.
     */
    public function processScan(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
        ]);

        $barang = app(SarprasBarcodeService::class)->resolveByCode($request->code);

        if (!$barang) {
            return response()->json([
                'success' => false,
                'message' => 'Barang tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $barang->barcode_data
        ]);
    }

    /**
     * Scan barcode/QR code (deprecated - use processScan instead).
     * @deprecated Use processScan() instead
     */
    public function scanBarcode(Request $request)
    {
        return $this->processScan($request);
    }

    /**
     * Generate barcode for all items.
     */
    public function generateAllBarcodes()
    {
        $barangs = Barang::whereNull('barcode')->orWhereNull('qr_code')->get();

        foreach ($barangs as $barang) {
            $barang->generateBarcode();
            $barang->generateQRCode();
        }

        return response()->json([
            'success' => true,
            'message' => 'Barcode berhasil digenerate untuk ' . $barangs->count() . ' barang'
        ]);
    }

    /**
     * Print barcode label.
     */
    public function printBarcode(Barang $barang)
    {
        $barang->load(['kategori', 'ruang']);
        return view('sarpras.print-barcode', compact('barang'));
    }

    /**
     * Bulk print barcodes.
     */
    public function bulkPrintBarcodes(Request $request)
    {
        $request->validate([
            'barang_ids' => 'required|array',
            'barang_ids.*' => 'exists:barang,id',
        ]);

        $barangs = app(SarprasBarcodeService::class)->findForBulkPrint($request->barang_ids);

        return view('sarpras.bulk-print-barcode', compact('barangs'));
    }

    /**
     * Show import form for barang.
     */
    public function importBarang()
    {
        return view('sarpras.barang.import');
    }

    /**
     * Download template Excel for barang import.
     */
    public function downloadBarangTemplate()
    {
        // Create sample data for template
        $sampleData = [
            [
                'nama_barang' => 'Laptop Dell Inspiron',
                'kode_barang' => 'LPT-001',
                'kategori' => 'Elektronik',
                'ruang' => 'Lab Komputer',
                'lokasi' => 'Gedung A Lantai 2',
                'merk' => 'Dell',
                'model' => 'Inspiron 15 3000',
                'serial_number' => 'SN123456789',
                'kondisi' => 'baik',
                'status' => 'tersedia',
                'harga_beli' => '5000000',
                'tanggal_pembelian' => '2024-01-15',
                'sumber_dana' => 'BOS',
                'deskripsi' => 'Laptop untuk pembelajaran komputer',
                'catatan' => 'Perlu upgrade RAM',
                'barcode' => '',
                'qr_code' => ''
            ],
            [
                'nama_barang' => 'Meja Guru',
                'kode_barang' => 'MJG-001',
                'kategori' => 'Furnitur',
                'ruang' => 'Ruang Guru',
                'lokasi' => 'Gedung B Lantai 1',
                'merk' => 'Olympic',
                'model' => 'Classic Wood',
                'serial_number' => '',
                'kondisi' => 'baik',
                'status' => 'tersedia',
                'harga_beli' => '800000',
                'tanggal_pembelian' => '2024-02-01',
                'sumber_dana' => 'Dana Komite',
                'deskripsi' => 'Meja kerja untuk guru',
                'catatan' => '',
                'barcode' => '',
                'qr_code' => ''
            ]
        ];

        // Create a new export class for template
        $templateExport = new class($sampleData) implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\WithColumnWidths {
            protected $data;

            public function __construct($data)
            {
                $this->data = $data;
            }

            public function array(): array
            {
                return $this->data;
            }

            public function headings(): array
            {
                return [
                    'nama_barang',
                    'kode_barang',
                    'kategori',
                    'ruang',
                    'lokasi',
                    'merk',
                    'model',
                    'serial_number',
                    'kondisi',
                    'status',
                    'harga_beli',
                    'tanggal_pembelian',
                    'sumber_dana',
                    'deskripsi',
                    'catatan',
                    'barcode',
                    'qr_code'
                ];
            }

            public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
            {
                return [
                    1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'color' => ['rgb' => '4472C4']]],
                    2 => ['fill' => ['fillType' => 'solid', 'color' => ['rgb' => 'E7E6E6']]],
                    3 => ['fill' => ['fillType' => 'solid', 'color' => ['rgb' => 'F2F2F2']]],
                ];
            }

            public function columnWidths(): array
            {
                return [
                    'A' => 30,  // nama_barang
                    'B' => 15,  // kode_barang
                    'C' => 20,  // kategori
                    'D' => 20,  // ruang
                    'E' => 25,  // lokasi
                    'F' => 15,  // merk
                    'G' => 20,  // model
                    'H' => 20,  // serial_number
                    'I' => 12,  // kondisi
                    'J' => 12,  // status
                    'K' => 15,  // harga_beli
                    'L' => 18,  // tanggal_pembelian
                    'M' => 20,  // sumber_dana
                    'N' => 35,  // deskripsi
                    'O' => 25,  // catatan
                    'P' => 18,  // barcode
                    'Q' => 18   // qr_code
                ];
            }
        };

        return Excel::download($templateExport, 'template-import-barang.xlsx');
    }

    /**
     * Process barang import.
     */
    public function processBarangImport(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            // Get file info for logging
            $file = $request->file('file');
            $fileName = $file->getClientOriginalName();
            $fileSize = $file->getSize();

            Log::info("Starting barang import process", [
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'user_id' => Auth::id()
            ]);

            // Create import instance
            $import = new BarangImport();

            // Import the file
            Excel::import($import, $file);

            // Get import results
            $importedCount = $import->getRowCount() ?? 0;
            $errors = $import->errors();
            $failures = $import->failures();

            Log::info("Barang import completed", [
                'imported_count' => $importedCount,
                'errors_count' => count($errors),
                'failures_count' => count($failures)
            ]);

            // Prepare success message with details
            $message = "Data barang berhasil diimpor!";
            $details = [];

            if ($importedCount > 0) {
                $details[] = "Berhasil mengimpor {$importedCount} barang";
            }

            if (count($failures) > 0) {
                $details[] = count($failures) . " barang gagal diimpor (cek log untuk detail)";
            }

            if (count($errors) > 0) {
                $details[] = count($errors) . " barang memiliki error validasi";
            }

            if (!empty($details)) {
                $message .= " (" . implode(', ', $details) . ")";
            }

            return redirect()->route('admin.sarpras.barang.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            Log::error("Barang import failed", [
                'error' => $e->getMessage(),
                'file' => $request->file('file')->getClientOriginalName(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat mengimpor data: ' . $e->getMessage());
        }
    }

    /**
     * Export barang data.
     */
    public function exportBarang(Request $request)
    {
        $query = Barang::with(['kategori', 'ruang']);

        // Apply filters
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->has('kondisi') && $request->kondisi !== '') {
            $query->where('kondisi', $request->kondisi);
        }

        if ($request->has('kategori_id') && $request->kategori_id !== '') {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->has('ruang_id') && $request->ruang_id !== '') {
            $query->where('ruang_id', $request->ruang_id);
        }

        $barangs = $query->get();

        return Excel::download(new BarangExport($barangs), 'barang-sarpras-' . date('Y-m-d') . '.xlsx');
    }

    /**
     * Export barang to PDF.
     */
    public function exportBarangPdf(Request $request)
    {
        $query = Barang::with(['kategori', 'ruang']);

        // Apply filters
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->has('kondisi') && $request->kondisi !== '') {
            $query->where('kondisi', $request->kondisi);
        }

        if ($request->has('kategori_id') && $request->kategori_id !== '') {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->has('ruang_id') && $request->ruang_id !== '') {
            $query->where('ruang_id', $request->ruang_id);
        }

        if ($request->has('search') && $request->search !== '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('kode_barang', 'like', '%' . $search . '%');
            });
        }

        $barangs = $query->orderBy('kode_barang', 'asc')->get();

        $pdf = Pdf::loadView('sarpras.barang-pdf', compact('barangs'));
        $pdf->setPaper('a4', 'landscape');

        return $pdf->download('data-barang-sarpras-' . date('Y-m-d') . '.pdf');
    }

    /**
     * Export barang to JSON.
     */
    public function exportBarangJson(Request $request)
    {
        $query = Barang::with(['kategori', 'ruang']);

        // Apply filters
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->has('kondisi') && $request->kondisi !== '') {
            $query->where('kondisi', $request->kondisi);
        }

        $barangs = $query->orderBy('kode_barang', 'asc')->get();

        return response()->json([
            'success' => true,
            'data' => $barangs,
            'total' => $barangs->count(),
            'exported_at' => now()->toIso8601String()
        ]);
    }

    /**
     * Export barang to XML.
     */
    public function exportBarangXml(Request $request)
    {
        $query = Barang::with(['kategori', 'ruang']);

        // Apply filters
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        $barangs = $query->orderBy('kode_barang', 'asc')->get();

        $xml = new \SimpleXMLElement('<barangs/>');
        $xml->addAttribute('exported_at', now()->toIso8601String());
        $xml->addAttribute('total', $barangs->count());

        foreach ($barangs as $barang) {
            $barangNode = $xml->addChild('barang');
            $barangNode->addChild('id', $barang->id);
            $barangNode->addChild('kode_barang', htmlspecialchars($barang->kode_barang));
            $barangNode->addChild('nama_barang', htmlspecialchars($barang->nama_barang));
            $barangNode->addChild('kategori', htmlspecialchars($barang->kategori?->nama_kategori ?? ''));
            $barangNode->addChild('ruang', htmlspecialchars($barang->ruang?->nama_ruang ?? ''));
            $barangNode->addChild('jumlah', $barang->jumlah);
            $barangNode->addChild('kondisi', $barang->kondisi);
            $barangNode->addChild('status', $barang->status);
        }

        return response($xml->asXML(), 200)
            ->header('Content-Type', 'application/xml')
            ->header('Content-Disposition', 'attachment; filename="data-barang-sarpras-' . date('Y-m-d') . '.xml"');
    }
}
