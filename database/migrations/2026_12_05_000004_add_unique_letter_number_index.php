<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * R11 — Unique index pada `letters.letter_number` (aman untuk produksi).
 *
 * MASALAH LAMA (N5)
 * -----------------
 * `letters.letter_number` hanya `string()->nullable()` tanpa constraint apa pun,
 * sehingga duplikasi nomor surat hanya dicegah di level aplikasi
 * (`Rule::unique('letters','letter_number')->where(type)` di
 * `LetterOutController::updateNumber()`). Dua request bersamaan atau data import
 * bisa menghasilkan nomor kembar tanpa terdeteksi.
 *
 * BENTUK INDEX: `(type, letter_number)` — SENGAJA di-scope `type` agar SELARAS
 * dengan validasi aplikasi yang sudah ada. Surat masuk tidak pernah diberi
 * `letter_number` (NULL), dan MySQL/SQLite mengizinkan banyak baris NULL pada
 * index unik, sehingga surat masuk tidak terpengaruh.
 *
 * KEAMANAN PRODUKSI
 * -----------------
 * Bila data lama sudah memuat duplikat, pembuatan unique index akan gagal dan
 * memblokir deploy. Karena itu migrasi ini:
 *   1. mendeteksi duplikat lebih dulu,
 *   2. bila ada duplikat → HANYA mencetak peringatan + instruksi manual, lalu
 *      `return` tanpa melempar exception (deploy tetap lanjut, situs tetap hidup),
 *   3. TIDAK PERNAH mengubah/menghapus nomor surat yang sudah terbit.
 * Untuk audit manual tersedia `php artisan letters:duplicate-numbers`.
 */
return new class extends Migration
{
    private const INDEX_NAME = 'letters_letter_number_unique';

    private function warn(string $message): void
    {
        try {
            \Illuminate\Support\Facades\Log::warning('[migrasi letters.letter_number] ' . $message);
        } catch (\Throwable $e) {
            // abaikan
        }

        if (PHP_SAPI === 'cli' && defined('STDERR')) {
            fwrite(STDERR, '  ! ' . $message . PHP_EOL);
        }
    }

    public function up(): void
    {
        if (!Schema::hasTable('letters')) {
            $this->warn('Tabel letters tidak ditemukan — migrasi dilewati.');
            return;
        }

        if (!Schema::hasColumn('letters', 'letter_number')) {
            $this->warn('Kolom letters.letter_number tidak ditemukan — migrasi dilewati.');
            return;
        }

        // 1. Deteksi duplikat (letter_number NULL diabaikan — surat masuk).
        $duplicates = DB::table('letters')
            ->select('type', 'letter_number', DB::raw('COUNT(*) as total'))
            ->whereNotNull('letter_number')
            ->where('letter_number', '!=', '')
            ->groupBy('type', 'letter_number')
            ->havingRaw('COUNT(*) > 1')
            ->orderByDesc('total')
            ->get();

        if ($duplicates->isNotEmpty()) {
            $this->warn('DITEMUKAN ' . $duplicates->count() . ' nomor surat duplikat — unique index TIDAK dipasang.');
            $this->warn('Jalankan `php artisan letters:duplicate-numbers` untuk daftar lengkap.');
            $this->warn('Perbaiki manual (JANGAN diubah otomatis — nomor terbit harus tetap utuh),');
            $this->warn('lalu jalankan ulang `php artisan migrate`.');

            foreach ($duplicates->take(10) as $row) {
                $this->warn(sprintf(
                    '  type=%s nomor="%s" → %s baris',
                    $row->type,
                    $row->letter_number,
                    $row->total
                ));
            }

            return;
        }

        // 2. Index unik (type, letter_number) — idempoten.
        if (!Schema::hasIndex('letters', self::INDEX_NAME)) {
            Schema::table('letters', function (Blueprint $table) {
                $table->unique(['type', 'letter_number'], self::INDEX_NAME);
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('letters')) {
            return;
        }

        try {
            if (Schema::hasIndex('letters', self::INDEX_NAME)) {
                Schema::table('letters', function (Blueprint $table) {
                    $table->dropUnique(self::INDEX_NAME);
                });
            }
        } catch (\Throwable $e) {
            $this->warn('Gagal menghapus ' . self::INDEX_NAME . ': ' . $e->getMessage());
        }
    }
};
