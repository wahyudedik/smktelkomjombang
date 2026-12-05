<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * R9 — Membuat unique index `letter_counters.counter_unique` BENAR-BENAR efektif.
 *
 * MASALAH LAMA
 * ------------
 * Index lama: unique(letter_format_id, scope_unit_code, year, month) dengan
 * `month` NULLABLE dan `scope_unit_code` NULLABLE. MySQL menganggap setiap NULL
 * berbeda, sehingga:
 *   - format period_mode 'year'/'all' menyimpan month = NULL  → UNLIMITED duplikat
 *   - format counter_scope 'global' menyimpan scope_unit_code = NULL → duplikat
 * Akibatnya dua request bersamaan bisa membuat dua baris counter dan menghasilkan
 * nomor surat kembar (temuan N2/N3).
 *
 * SOLUSI (Opsi B — generated column)
 * ----------------------------------
 * Tambah dua kolom turunan (bukan input aplikasi) yang menormalkan NULL:
 *   - scope_key = COALESCE(scope_unit_code, '')
 *   - month_key = COALESCE(month, 0)
 * lalu index unik memakai kedua kolom turunan itu. `month` dan `scope_unit_code`
 * TIDAK diubah nilainya, sehingga SEMUA pembaca lama (service, controller, seeder,
 * test) tetap berperilaku sama — `month = NULL` tetap berarti "tanpa periode bulan".
 *
 * Kompatibilitas: dipakai VIRTUAL generated column karena SQLite (test suite)
 * melarang `ALTER TABLE ADD COLUMN` untuk kolom STORED generated. MySQL 8
 * mengizinkan secondary unique index di atas kolom VIRTUAL generated.
 *
 * KEAMANAN PRODUKSI
 * -----------------
 * Bila data lama SUDAH mengandung duplikat, penambahan unique index akan gagal.
 * Migrasi ini MENDETEKSI lebih dulu dan — bila ada duplikat — hanya mencetak
 * peringatan + instruksi manual tanpa melempar exception, agar deploy tidak
 * berhenti di tengah. Index lama (`counter_unique`) baru dihapus SETELAH index
 * baru berhasil dibuat, jadi tidak pernah ada jendela tanpa proteksi.
 */
return new class extends Migration
{
    /**
     * Cetak peringatan tanpa menghentikan migrasi.
     *
     * Kelas `Illuminate\Database\Migrations\Migration` TIDAK menyediakan
     * `$this->command`, sehingga peringatan ditulis ke STDERR (CLI) dan
     * dicatat ke log agar tetap terlihat di `artisan migrate` maupun deploy.
     */
    private function warn(string $message): void
    {
        try {
            \Illuminate\Support\Facades\Log::warning('[migrasi letter_counters] ' . $message);
        } catch (\Throwable $e) {
            // Log tidak tersedia — abaikan, jangan gagalkan migrasi.
        }

        if (PHP_SAPI === 'cli' && defined('STDERR')) {
            fwrite(STDERR, '  ! ' . $message . PHP_EOL);
        }
    }

    public function up(): void
    {
        if (!Schema::hasTable('letter_counters')) {
            $this->warn('Tabel letter_counters tidak ditemukan — migrasi dilewati.');
            return;
        }

        // 1. Tambah generated column penormal NULL (idempoten).
        //
        // Memakai VIRTUAL (bukan STORED): SQLite melarang `ALTER TABLE ADD COLUMN`
        // untuk kolom STORED generated, sedangkan VIRTUAL diterima SQLite maupun
        // MySQL 8 — dan MySQL tetap mengizinkan secondary index di atas kolom
        // VIRTUAL generated.
        if (!Schema::hasColumn('letter_counters', 'scope_key')) {
            Schema::table('letter_counters', function (Blueprint $table) {
                $table->string('scope_key', 50)
                    ->nullable()
                    ->virtualAs("COALESCE(scope_unit_code, '')")
                    ->after('scope_unit_code');
            });
        }

        if (!Schema::hasColumn('letter_counters', 'month_key')) {
            Schema::table('letter_counters', function (Blueprint $table) {
                $table->integer('month_key')
                    ->nullable()
                    ->virtualAs('COALESCE(month, 0)')
                    ->after('month');
            });
        }

        // 2. Deteksi duplikat data lama SEBELUM index unik dibuat.
        $duplicates = DB::table('letter_counters')
            ->select(
                'letter_format_id',
                DB::raw("COALESCE(scope_unit_code, '') as scope_key"),
                'year',
                DB::raw('COALESCE(month, 0) as month_key'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('letter_format_id', DB::raw("COALESCE(scope_unit_code, '')"), 'year', DB::raw('COALESCE(month, 0)'))
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($duplicates->isNotEmpty()) {
            $this->warn('DITEMUKAN ' . $duplicates->count() . ' kelompok counter duplikat pada letter_counters.');
            $this->warn('Unique index TIDAK dipasang otomatis. Contoh kelompok duplikat:');

            foreach ($duplicates->take(10) as $row) {
                $this->warn(sprintf(
                    '  format_id=%s scope=%s year=%s month=%s → %s baris',
                    $row->letter_format_id,
                    $row->scope_key,
                    $row->year,
                    $row->month_key,
                    $row->total
                ));
            }

            $this->warn('Rekomendasi manual: periksa baris tersebut, gabungkan/pertahankan');
            $this->warn('satu baris dengan current_value TERTINGGI, hapus sisanya, lalu ulangi migrasi.');
            $this->warn('JANGAN menjalankan penghapusan otomatis — nomor surat yang sudah terbit');
            $this->warn('harus tetap utuh (lihat aturan AGENTS.md).');

            // Index lama dibiarkan apa adanya agar tidak menghilangkan proteksi parsial.
            return;
        }

        // 3. Buat unique index efektif (menggantikan counter_unique lama).
        if (!Schema::hasIndex('letter_counters', 'counter_unique_effective')) {
            Schema::table('letter_counters', function (Blueprint $table) {
                $table->unique(
                    ['letter_format_id', 'scope_key', 'year', 'month_key'],
                    'counter_unique_effective'
                );
            });
        }

        // 4. Hapus index lama SETELAH index baru ada (tanpa jendela tanpa proteksi).
        if (Schema::hasIndex('letter_counters', 'counter_unique')) {
            Schema::table('letter_counters', function (Blueprint $table) {
                $table->dropUnique('counter_unique');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('letter_counters')) {
            return;
        }

        // Kembalikan index lama lebih dulu (idempoten, aman untuk MySQL & SQLite).
        try {
            if (!Schema::hasIndex('letter_counters', 'counter_unique')) {
                Schema::table('letter_counters', function (Blueprint $table) {
                    $table->unique(
                        ['letter_format_id', 'scope_unit_code', 'year', 'month'],
                        'counter_unique'
                    );
                });
            }
        } catch (\Throwable $e) {
            $this->warn('Gagal membuat ulang counter_unique: ' . $e->getMessage());
        }

        try {
            if (Schema::hasIndex('letter_counters', 'counter_unique_effective')) {
                Schema::table('letter_counters', function (Blueprint $table) {
                    $table->dropUnique('counter_unique_effective');
                });
            }
        } catch (\Throwable $e) {
            $this->warn('Gagal menghapus counter_unique_effective: ' . $e->getMessage());
        }

        foreach (['month_key', 'scope_key'] as $column) {
            if (Schema::hasColumn('letter_counters', $column)) {
                try {
                    Schema::table('letter_counters', function (Blueprint $table) use ($column) {
                        $table->dropColumn($column);
                    });
                } catch (\Throwable $e) {
                    $this->warn("Gagal menghapus kolom {$column}: " . $e->getMessage());
                }
            }
        }
    }
};
