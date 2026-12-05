<?php

namespace App\Services\Osis;

use App\Models\Calon;
use App\Models\OsisElection;
use App\Models\Pemilih;
use App\Models\Siswa;
use App\Models\Voting;
use Illuminate\Support\Facades\DB;

/**
 * Logika bisnis pemungutan suara OSIS (jalur login).
 *
 * Diekstrak dari OSISController tanpa perubahan perilaku: urutan query,
 * lockForUpdate, double-check, dan penulisan marker vote dipertahankan persis.
 */
class OsisVotingService
{
    /**
     * Resolve record pemilih guru (user_type='guru') untuk user login.
     */
    public function resolveGuruPemilih(int $userId): ?Pemilih
    {
        return Pemilih::where('user_id', $userId)->where('user_type', 'guru')->first();
    }

    /**
     * Gate `pemilihs.is_active` untuk jalur vote SISWA login.
     *
     * Tabel `siswas` tidak punya kolom `is_active` — penanda "siswa aktif sebagai
     * pemilih" ada di record `pemilihs` (user_type siswa, dibuat admin via
     * generate/import pemilih). Jika record pemilih terkait ADA dan sudah
     * dinonaktifkan admin → siswa ditolak vote (konsisten dengan voting publik
     * di PublicOsisController yang menegakkan pemilihs.is_active).
     *
     * Return null jika siswa TIDAK punya record pemilih (jalur siswa tetap
     * diperbolehkan vote via siswa_id — semantik lama tidak berubah).
     *
     * @return string|null Pesan error jika ditolak, null jika lolos gate.
     */
    public function siswaPemilihInactiveError(Siswa $siswa): ?string
    {
        // Konsisten dengan sinkronisasi marker di pencatatan vote:
        // user_type 'siswa' ATAU null (legacy record tanpa user_type).
        $pemilih = Pemilih::where('user_id', $siswa->user_id)
            ->where(function ($query) {
                $query->where('user_type', 'siswa')->orWhereNull('user_type');
            })
            ->first();

        if ($pemilih && !$pemilih->is_active) {
            return 'Akun Anda tidak aktif sebagai pemilih. Hubungi admin sekolah untuk mengaktifkan kembali akun Anda.';
        }

        return null;
    }

    /**
     * Catat 1–2 vote guru dalam SATU transaksi (lockForUpdate + double-check).
     *
     * @param  array<int, int>  $calonIds
     * @return bool true bila vote tercatat, false bila kalah race / sudah memilih.
     */
    public function recordGuruVotes(
        Pemilih $pemilih,
        array $calonIds,
        OsisElection $election,
        ?string $ipAddress,
        ?string $userAgent
    ): bool {
        return DB::transaction(function () use ($pemilih, $calonIds, $election, $ipAddress, $userAgent) {
            // Lock the pemilih row so concurrent requests queue up instead of racing
            $lockedPemilih = Pemilih::whereKey($pemilih->id)->lockForUpdate()->first();

            // Double-check inside the transaction (another request may have
            // voted first / pemilih dinonaktifkan) — pola yang sama dengan
            // PublicOsisController (lock + is_active + hasVoted).
            if (!$lockedPemilih || !$lockedPemilih->is_active || $lockedPemilih->hasVoted()) {
                return false;
            }

            // Also check for an existing valid voting record (belt & suspenders)
            $alreadyVoted = Voting::where('pemilih_id', $lockedPemilih->id)
                ->where('election_id', $election->id)
                ->where('is_valid', true)
                ->exists();

            if ($alreadyVoted) {
                // Sync the pemilih flag if it diverged from the voting table
                $lockedPemilih->markAsVoted($ipAddress, $userAgent);
                return false;
            }

            // Insert N baris voting (1 atau 2) — masing-masing dengan calon BERBEDA,
            // pemilih_id + election_id sama, waktu/ip/user-agent/is_valid lengkap
            foreach ($calonIds as $calonId) {
                Voting::create([
                    'calon_id' => $calonId,
                    'pemilih_id' => $lockedPemilih->id,
                    'siswa_id' => null,
                    'election_id' => $election->id,
                    'waktu_voting' => now(),
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'is_valid' => true,
                ]);
            }

            // Mark pemilih as voted (sets status = 'sudah_memilih') — guru dianggap
            // sudah memilih setelah submit, berapa pun jumlah pilihan (1 atau 2)
            $lockedPemilih->markAsVoted($ipAddress, $userAgent);

            return true;
        });
    }

    /**
     * Catat satu vote siswa (via siswa_id) dalam transaksi + lockForUpdate.
     *
     * @return bool true bila vote tercatat, false bila kalah race / sudah memilih.
     */
    public function recordSiswaVote(
        Siswa $siswa,
        Calon $calon,
        OsisElection $election,
        ?string $ipAddress,
        ?string $userAgent
    ): bool {
        return DB::transaction(function () use ($siswa, $calon, $election, $ipAddress, $userAgent) {
            // Lock the siswa row so concurrent requests queue up instead of racing
            $lockedSiswa = Siswa::whereKey($siswa->id)->lockForUpdate()->first();

            // Double-check inside the transaction (another request may have voted first)
            if (!$lockedSiswa || $lockedSiswa->hasVotedOsis()) {
                return false;
            }

            // Also check for an existing valid voting record (belt & suspenders)
            $alreadyVoted = Voting::where('siswa_id', $lockedSiswa->id)
                ->where('election_id', $election->id)
                ->where('is_valid', true)
                ->exists();

            if ($alreadyVoted) {
                // Sync the siswa flag if it diverged from the voting table
                $lockedSiswa->markAsVoted($ipAddress, $userAgent);
                return false;
            }

            // Create vote record (pemilih_id is nullable; vote tracked via siswa_id)
            Voting::create([
                'calon_id' => $calon->id,
                'pemilih_id' => null,
                'siswa_id' => $lockedSiswa->id,
                'election_id' => $election->id,
                'waktu_voting' => now(),
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'is_valid' => true,
            ]);

            // Marker 1: mark siswa as voted
            $lockedSiswa->markAsVoted($ipAddress, $userAgent);

            // Marker 2: mark related pemilih record as sudah_memilih (if any exists)
            Pemilih::where('user_id', $lockedSiswa->user_id)
                ->where(function ($query) {
                    $query->where('user_type', 'siswa')->orWhereNull('user_type');
                })
                ->where('status', '!=', 'sudah_memilih')
                ->get()
                ->each(function (Pemilih $pemilih) use ($ipAddress, $userAgent) {
                    $pemilih->markAsVoted($ipAddress, $userAgent);
                });

            return true;
        });
    }
}
