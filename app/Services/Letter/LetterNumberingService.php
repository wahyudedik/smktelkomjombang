<?php

namespace App\Services\Letter;

use App\Models\Letter;
use App\Models\LetterCounter;
use App\Models\LetterCounterReset;
use App\Models\LetterFormat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Service penomoran surat — fase 3: hanya BACA + RESET, tidak menyentuh alur terbit nomor.
 *
 * Aturan penting (jangan dilanggar):
 *  - Service ini TIDAK BOLEH memanggil `LetterOutController::store()`.
 *  - `nextNumberPreview()` dan `currentCounters()` bersifat READ-ONLY: tidak menaikkan
 *    `letter_counters.current_value` dan tidak menulis apa pun ke database.
 *  - `resetCounter()` hanya menggeser `letter_counters.current_value`. Tabel `letters`
 *    TIDAK pernah di-update/di-delete, sehingga nomor surat yang sudah terbit tetap utuh.
 *
 * Algoritma perakitan nomor di sini adalah DUPLIKASI BACA dari
 * `LetterOutController::store()` (baca counter → +1 → render segmen). Logika asli di
 * controller sengaja tidak dipindahkan agar perilaku penomoran otomatis tidak berubah.
 */
class LetterNumberingService
{
    /**
     * Mode reset yang diizinkan.
     *
     *  - `year`   : semua counter pada tahun tertentu.
     *  - `month`  : counter pada tahun + bulan tertentu.
     *  - `all`    : SEMUA counter, lintas tahun & bulan (R10).
     *  - `manual` : alias lama dari `all`, dipertahankan demi kompatibilitas.
     */
    public const MODES = ['year', 'month', 'all', 'manual'];

    /**
     * Preview nomor yang AKAN dipakai berikutnya untuk format keluar aktif pertama.
     *
     * @param  int|null  $year   Tahun periode (default: tahun berjalan).
     * @param  int|null  $month  Bulan periode (default: bulan berjalan; hanya dipakai bila period_mode = 'month').
     */
    public function nextNumberPreview(?int $year = null, ?int $month = null): string
    {
        $format = LetterFormat::where('type', 'out')
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if (!$format) {
            return '-';
        }

        return $this->previewForFormat($format, $year, $month);
    }

    /**
     * Preview nomor berikutnya untuk format tertentu (read-only).
     */
    public function previewForFormat(LetterFormat $format, ?int $year = null, ?int $month = null, ?User $user = null): string
    {
        $user ??= Auth::user();
        $origin = Carbon::now();

        $year = $year ?? (int) $origin->year;
        $month = $month ?? (int) $origin->month;

        $scopeUnitCode = $format->counter_scope === 'unit'
            ? ($user->unit_code ?? null)
            : null;

        // Baca counter TANPA lockForUpdate / tanpa menaikkan nilai.
        //
        // R10: `period_mode = 'all'` berarti SATU counter berjalan terus lintas tahun.
        // Sebelumnya filter `where('year', $year)` selalu diterapkan sehingga mode `all`
        // berperilaku identik dengan `year`.
        $query = LetterCounter::where('letter_format_id', $format->id)
            ->where('scope_unit_code', $scopeUnitCode);

        if ($format->period_mode === 'month') {
            $query->where('year', $year)->where('month', $month);
        } elseif ($format->period_mode !== 'all') {
            $query->where('year', $year);
        }

        // Untuk mode `all` ambil baris counter terbaru agar urutan nomor melanjutkan
        // counter terakhir (bukan baris arbitrer lama).
        $counter = $query->orderByDesc('id')->first();
        $sequence = ((int) ($counter->current_value ?? 0)) + 1;

        return $this->renderNumber($format, $sequence, $year, $month, $origin->day, $user);
    }

    /**
     * Daftar counter aktif beserta contoh nomor terakhir yang terbit.
     *
     * @return array<int, array<string, mixed>>
     */
    public function currentCounters(): array
    {
        $rows = [];

        $counters = LetterCounter::with('format')
            ->orderBy('letter_format_id')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        foreach ($counters as $counter) {
            $format = $counter->format;
            $lastLetter = $this->lastIssuedLetter($counter);

            $rows[] = [
                'id' => $counter->id,
                'format_id' => $counter->letter_format_id,
                'format_name' => $format->name ?? '(format dihapus)',
                'period_mode' => $format->period_mode ?? '-',
                'counter_scope' => $format->counter_scope ?? '-',
                'scope_unit_code' => $counter->scope_unit_code,
                'year' => $counter->year,
                'month' => $counter->month,
                'current_value' => (int) $counter->current_value,
                'next_value' => (int) $counter->current_value + 1,
                'last_number' => $lastLetter?->letter_number,
                'last_sequence' => $lastLetter?->sequence_number,
            ];
        }

        return $rows;
    }

    /**
     * Reset counter ke 0 (nomor berikutnya mulai dari 1).
     *
     * Mode:
     *  - `year`   : semua counter dengan `year = $year` (semua bulan).
     *  - `month`  : counter dengan `year = $year` DAN `month = $month`.
     *  - `all`    : SEMUA counter, tanpa filter tahun/bulan (R10).
     *  - `manual` : alias lama dari `all` (kompatibilitas).
     *
     * Semua mode tetap membutuhkan konfirmasi teks `RESET` di UI.
     *
     * `$formatId` opsional: bila diisi, reset dibatasi pada format tersebut.
     *
     * KEAMANAN: hanya `letter_counters.current_value` yang diubah. Tabel `letters`
     * tidak disentuh sama sekali (tidak di-update, tidak dihapus).
     *
     * @return Collection<int, LetterCounterReset> Satu baris audit per counter yang direset.
     */
    public function resetCounter(
        string $mode,
        ?int $year,
        ?int $month,
        string $reason,
        ?int $formatId,
        int $userId
    ): Collection {
        if (!in_array($mode, self::MODES, true)) {
            throw new \InvalidArgumentException("Mode reset tidak dikenal: {$mode}");
        }

        return DB::transaction(function () use ($mode, $year, $month, $reason, $formatId, $userId) {
            $query = LetterCounter::query();

            if ($formatId !== null) {
                $query->where('letter_format_id', $formatId);
            }

            if ($mode === 'year') {
                $query->where('year', $year);
            } elseif ($mode === 'month') {
                $query->where('year', $year)->where('month', $month);
            }
            // mode 'all' dan 'manual' → TANPA filter periode (semua counter, semua tahun).

            $counters = $query->lockForUpdate()->get();

            $audits = new Collection();

            foreach ($counters as $counter) {
                $previous = (int) $counter->current_value;

                // Hanya nilai counter yang digeser. Baris counter TIDAK dihapus.
                $counter->update(['current_value' => 0]);

                $audits->push(LetterCounterReset::create([
                    'letter_format_id' => $counter->letter_format_id,
                    'scope_unit_code' => $counter->scope_unit_code,
                    'year' => $counter->year,
                    'month' => $counter->month,
                    'previous_value' => $previous,
                    'new_value' => 0,
                    'mode' => $mode,
                    'reason' => $reason,
                    'user_id' => $userId,
                ]));
            }

            return $audits;
        });
    }

    /**
     * Surat terakhir yang terbit pada periode counter (untuk contoh nomor di UI).
     * Read-only.
     */
    private function lastIssuedLetter(LetterCounter $counter): ?Letter
    {
        $query = Letter::where('type', 'outgoing')
            ->where('letter_format_id', $counter->letter_format_id)
            ->whereYear('letter_date', $counter->year);

        if ($counter->month !== null) {
            $query->whereMonth('letter_date', $counter->month);
        }

        if ($counter->scope_unit_code !== null) {
            $unitCode = $counter->scope_unit_code;
            $query->whereHas('creator', function ($q) use ($unitCode) {
                $q->where('unit_code', $unitCode);
            });
        }

        return $query->latest('sequence_number')->first();
    }

    /**
     * Render nomor dari segmen format — duplikasi baca dari
     * `LetterOutController::store()` (baris ~146-176) agar preview identik.
     */
    private function renderNumber(
        LetterFormat $format,
        int $sequence,
        int $year,
        int $month,
        int $day,
        ?User $user
    ): string {
        $number = '';

        $segments = $format->segments()->orderBy('order')->get();

        foreach ($segments as $segment) {
            switch ($segment->type) {
                case 'sequence':
                    $number .= str_pad((string) $sequence, $segment->padding ?? 1, '0', STR_PAD_LEFT);
                    break;
                case 'text':
                    $number .= $segment->value;
                    break;
                case 'unit_code':
                    $number .= $user->unit_code ?? 'GEN';
                    break;
                case 'month_roman':
                    $number .= $this->intToRoman($month);
                    break;
                case 'month_number':
                    $number .= str_pad((string) $month, 2, '0', STR_PAD_LEFT);
                    break;
                case 'year':
                    $number .= $year;
                    break;
                case 'year_roman':
                    $number .= $this->intToRoman($year);
                    break;
                case 'day':
                    $number .= str_pad((string) $day, 2, '0', STR_PAD_LEFT);
                    break;
            }
        }

        return $number;
    }

    /**
     * Konversi angka ke Romawi — identik dengan `LetterOutController::intToRoman()`.
     */
    private function intToRoman(int $number): string
    {
        $map = [
            'M' => 1000,
            'CM' => 900,
            'D' => 500,
            'CD' => 400,
            'C' => 100,
            'XC' => 90,
            'L' => 50,
            'XL' => 40,
            'X' => 10,
            'IX' => 9,
            'V' => 5,
            'IV' => 4,
            'I' => 1,
        ];

        $returnValue = '';

        while ($number > 0) {
            foreach ($map as $roman => $int) {
                if ($number >= $int) {
                    $number -= $int;
                    $returnValue .= $roman;
                    break;
                }
            }
        }

        return $returnValue;
    }
}
