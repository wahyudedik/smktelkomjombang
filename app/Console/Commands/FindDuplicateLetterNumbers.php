<?php

namespace App\Console\Commands;

use App\Models\Letter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit READ-ONLY duplikat nomor surat (R11).
 *
 * Dipakai SEBELUM deploy untuk memastikan unique index
 * `letters_letter_number_unique` dapat dipasang. Command ini:
 *  - TIDAK mengubah / menghapus / menomori ulang surat apa pun,
 *  - hanya membaca dan menampilkan laporan,
 *  - keluar dengan kode 1 bila duplikat ditemukan (agar bisa dipakai di CI/pipeline).
 *
 * Usage:
 *   php artisan letters:duplicate-numbers
 *   php artisan letters:duplicate-numbers --limit=50
 */
class FindDuplicateLetterNumbers extends Command
{
    protected $signature = 'letters:duplicate-numbers
                            {--limit=20 : Jumlah maksimum kelompok duplikat yang ditampilkan}';

    protected $description = 'Audit READ-ONLY nomor surat duplikat (bahan prasyarat unique index letters.letter_number)';

    public function handle(): int
    {
        if (!Schema::hasTable('letters')) {
            $this->error('Tabel `letters` tidak ditemukan pada koneksi ini.');
            return self::FAILURE;
        }

        $limit = max(1, (int) $this->option('limit'));

        $duplicates = DB::table('letters')
            ->select('type', 'letter_number', DB::raw('COUNT(*) as total'))
            ->whereNotNull('letter_number')
            ->where('letter_number', '!=', '')
            ->groupBy('type', 'letter_number')
            ->havingRaw('COUNT(*) > 1')
            ->orderByDesc('total')
            ->orderBy('letter_number')
            ->get();

        $this->newLine();
        $this->info('=== AUDIT NOMOR SURAT DUPLIKAT (READ-ONLY) ===');
        $this->line('Total surat              : ' . Letter::count());
        $this->line('Total surat bernomor     : ' . Letter::whereNotNull('letter_number')->where('letter_number', '!=', '')->count());
        $this->line('Kelompok duplikat        : ' . $duplicates->count());

        if ($duplicates->isEmpty()) {
            $this->newLine();
            $this->info('Bersih — tidak ada nomor surat duplikat. Unique index aman dipasang.');
            $this->line('Jalankan: php artisan migrate');
            $this->newLine();

            return self::SUCCESS;
        }

        $rows = [];

        foreach ($duplicates->take($limit) as $dup) {
            $letters = Letter::where('type', $dup->type)
                ->where('letter_number', $dup->letter_number)
                ->orderBy('id')
                ->get(['id', 'letter_date', 'sequence_number', 'status', 'created_by']);

            $rows[] = [
                $dup->type,
                $dup->letter_number,
                $dup->total,
                $letters->pluck('id')->implode(', '),
                $letters->pluck('letter_date')->map(fn ($d) => (string) $d)->implode(', '),
            ];
        }

        $this->newLine();
        $this->table(
            ['Type', 'Nomor Surat', 'Jumlah', 'ID Surat', 'Tanggal Surat'],
            $rows
        );

        if ($duplicates->count() > $limit) {
            $this->warn('Menampilkan ' . $limit . ' dari ' . $duplicates->count() . ' kelompok. Naikkan --limit untuk melihat sisanya.');
        }

        $this->newLine();
        $this->warn('TINDAKAN MANUAL YANG DISARANKAN (JANGAN otomatis):');
        $this->line('1. Tentukan nomor mana yang benar per kelompok (cek arsip fisik / LetterActivityLog).');
        $this->line('2. Perbaiki nomor lewat UI "Edit Nomor Surat" agar jejak audit `number_edited` tercatat.');
        $this->line('3. Ulangi command ini sampai bersih, lalu jalankan `php artisan migrate`.');
        $this->line('JANGAN meng-UPDATE/DELETE tabel letters secara manual tanpa persetujuan pemilik modul.');
        $this->newLine();

        return self::FAILURE;
    }
}
