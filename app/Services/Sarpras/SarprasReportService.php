<?php

namespace App\Services\Sarpras;

use App\Models\Barang;
use App\Models\KategoriSarpras;
use App\Models\Maintenance;
use App\Models\Ruang;
use App\Models\Sarana;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Agregasi statistik/report modul Sarpras.
 *
 * Data yang dihasilkan dikonsumsi langsung oleh view (dashboard & reports).
 * Tidak ada Request/Response di sini — hanya query agregasi.
 */
class SarprasReportService
{
    /**
     * Statistik dashboard (dipakai di dalam cache()->remember() oleh controller).
     *
     * @return array<string, mixed>
     */
    public function dashboardStats(): array
    {
        $stats = [
            'total_kategori' => KategoriSarpras::count(),
            'total_barang' => Barang::count(),
            'total_ruang' => Ruang::count(),
            'total_maintenance' => Maintenance::count(),
            'total_sarana' => Sarana::count(),
            'barang_baik' => Barang::where('kondisi', 'baik')->count(),
            'barang_rusak' => Barang::where('kondisi', 'rusak')->count(),
            'ruang_aktif' => Ruang::where('status', 'aktif')->count(),
            'maintenance_selesai' => Maintenance::where('status', 'selesai')->count(),
            // Performance: use database query instead of loading all sarana into memory
            'total_sarana_nilai' => DB::table('sarana_barang')
                ->join('barang', 'barang.id', '=', 'sarana_barang.barang_id')
                ->selectRaw('COALESCE(SUM(barang.harga_beli * sarana_barang.jumlah), 0) as total')
                ->value('total'),
        ];

        // Get barang rusak yang perlu maintenance (belum ada maintenance aktif)
        // Status valid sesuai validasi SarprasController::storeMaintenance()/updateMaintenance():
        // dijadwalkan, sedang_dikerjakan, dalam_proses, selesai, dibatalkan.
        // Maintenance dianggap "aktif" selama belum selesai/dibatalkan.
        $stats['barang_rusak_perlu_maintenance'] = Barang::where('kondisi', 'rusak')
            ->whereDoesntHave('maintenance', function ($query) {
                $query->whereIn('status', ['dijadwalkan', 'sedang_dikerjakan', 'dalam_proses']);
            })
            ->count();

        // Get sarana yang perlu update (lebih dari 6 bulan tidak diupdate atau ada barang rusak)
        $stats['sarana_perlu_update'] = Sarana::where(function ($query) {
            $query->where('updated_at', '<', Carbon::now()->subMonths(6))
                ->orWhereHas('barang', function ($q) {
                    $q->where('sarana_barang.kondisi', 'rusak');
                });
        })->count();

        // Get barang rusak di sarana yang perlu perhatian
        $stats['barang_rusak_di_sarana'] = DB::table('sarana_barang')
            ->where('kondisi', 'rusak')
            ->count();

        return $stats;
    }

    /**
     * Maintenance terbaru untuk dashboard.
     */
    public function recentMaintenance(int $limit = 5): Collection
    {
        return Maintenance::with(['user', 'barang', 'ruang'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Sarana terbaru untuk dashboard.
     */
    public function recentSarana(int $limit = 5): Collection
    {
        return Sarana::with(['ruang', 'barang.kategori'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Seluruh data halaman reports.
     *
     * @return array{stats: array<string, mixed>, kategori_stats: Collection, maintenance_by_month: Collection, analytics: array<string, mixed>}
     */
    public function reportsData(): array
    {
        $stats = [
            'total_barang' => Barang::count(),
            'barang_baik' => Barang::where('kondisi', 'baik')->count(),
            'barang_rusak' => Barang::where('kondisi', 'rusak')->count(),
            'barang_hilang' => Barang::where('kondisi', 'hilang')->count(),
            'total_ruang' => Ruang::count(),
            'ruang_aktif' => Ruang::where('status', 'aktif')->count(),
            'ruang_rusak' => Ruang::where('kondisi', 'rusak')->count(),
            'maintenance_selesai' => Maintenance::where('status', 'selesai')->count(),
            'maintenance_berjalan' => Maintenance::where('status', 'sedang_dikerjakan')->count(),
        ];

        $kategori_stats = KategoriSarpras::withCount('barang')
            ->orderBy('barang_count', 'desc')
            ->get();

        $maintenance_by_month = Maintenance::selectRaw('MONTH(tanggal_maintenance) as month, COUNT(*) as count')
            ->whereYear('tanggal_maintenance', now()->year)
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Analytics data for the view
        $analytics = [
            'total_categories' => KategoriSarpras::count(),
            'total_items' => Barang::count(),
            'total_rooms' => Ruang::count(),
            'total_value' => Barang::sum('harga_beli') ?? 0,
            'items_by_category' => $kategori_stats,
            'maintenance_pending' => Maintenance::where('status', 'dijadwalkan')->count(),
            'maintenance_in_progress' => Maintenance::where('status', 'sedang_dikerjakan')->count(),
            'maintenance_completed' => Maintenance::where('status', 'selesai')->count(),
            'maintenance_cancelled' => Maintenance::where('status', 'dibatalkan')->count(),
            'items_good' => Barang::where('kondisi', 'baik')->count(),
            'items_good_percentage' => Barang::count() > 0 ? round((Barang::where('kondisi', 'baik')->count() / Barang::count()) * 100, 1) : 0,
            'items_repair' => Barang::where('kondisi', 'rusak')->count(),
            'items_repair_percentage' => Barang::count() > 0 ? round((Barang::where('kondisi', 'rusak')->count() / Barang::count()) * 100, 1) : 0,
            'items_damaged' => Barang::where('kondisi', 'hilang')->count(),
            'items_damaged_percentage' => Barang::count() > 0 ? round((Barang::where('kondisi', 'hilang')->count() / Barang::count()) * 100, 1) : 0,
            'maintenance_cost_month' => Maintenance::whereMonth('tanggal_maintenance', now()->month)->sum('biaya') ?? 0,
            'maintenance_cost_year' => Maintenance::whereYear('tanggal_maintenance', now()->year)->sum('biaya') ?? 0,
            'maintenance_cost_total' => Maintenance::sum('biaya') ?? 0,
            'maintenance_cost_average' => Maintenance::count() > 0 ? round(Maintenance::avg('biaya'), 0) : 0,
            'recent_activities' => Maintenance::with(['user', 'barang', 'ruang'])->latest()->limit(10)->get(),
        ];

        return [
            'stats' => $stats,
            'kategori_stats' => $kategori_stats,
            'maintenance_by_month' => $maintenance_by_month,
            'analytics' => $analytics,
        ];
    }
}
