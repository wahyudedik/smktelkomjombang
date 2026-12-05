<?php

namespace App\Services\Osis;

use App\Models\Calon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as BaseCollection;

/**
 * Logika domain kandidat OSIS: query filter, export, data dropdown siswa,
 * dan pemilihan kandidat untuk surat suara (ballot).
 *
 * Semua query dan cache key/TTL dipindahkan apa adanya dari OSISController.
 */
class OsisCalonService
{
    /**
     * Daftar siswa aktif untuk dropdown (cached 5 menit).
     *
     * @return Collection<int, \App\Models\Siswa>
     */
    public function activeStudentsForDropdown(): Collection
    {
        return cache()->remember('active_siswas_dropdown', 300, function () {
            return \App\Models\Siswa::where('status', 'aktif')
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'nis', 'kelas', 'email', 'jenis_kelamin']);
        });
    }

    /**
     * Daftar kelas unik siswa aktif untuk dropdown (cached 10 menit).
     *
     * @return BaseCollection<int, string>
     */
    public function activeStudentClasses(): BaseCollection
    {
        return cache()->remember('active_siswa_kelas', 600, function () {
            return \App\Models\Siswa::where('status', 'aktif')
                ->whereNotNull('kelas')
                ->distinct()
                ->pluck('kelas')
                ->sort()
                ->values();
        });
    }

    /**
     * Query dasar daftar calon dengan filter status/jenis pencalonan/pencarian.
     */
    public function filteredIndexQuery(Request $request): Builder
    {
        $query = Calon::query();

        // Filter by status (lebih robust: check filled)
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Filter by pencalonan type (lebih robust: check filled)
        if ($request->filled('jenis_pencalonan')) {
            $query->where('jenis_pencalonan', $request->jenis_pencalonan);
        }

        // Search by name (lebih robust: check filled dan trim)
        if ($request->filled('search')) {
            $search = trim($request->search);
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_ketua', 'like', '%' . $search . '%')
                        ->orWhere('nama_wakil', 'like', '%' . $search . '%');
                });
            }
        }

        return $query;
    }

    /**
     * Query export calon (dengan jumlah vote) + filter status/jenis pencalonan.
     */
    public function exportQuery(Request $request): Builder
    {
        $query = Calon::withCount('votings');

        // Apply filters
        if ($request->has('status') && $request->status !== '') {
            if ($request->status === 'aktif') {
                $query->where('is_active', true);
            } elseif ($request->status === 'tidak_aktif') {
                $query->where('is_active', false);
            }
        }

        if ($request->has('jenis_pencalonan') && $request->jenis_pencalonan !== '') {
            $query->where('jenis_pencalonan', $request->jenis_pencalonan);
        }

        return $query;
    }

    /**
     * Kandidat untuk surat suara (ballot).
     *
     * Aturan bisnis filter gender kandidat:
     * - Guru → melihat SEMUA kandidat aktif
     * - Siswa L → hanya kandidat L; Siswi P → hanya kandidat P
     * - Fallback aman: jenis_kelamin null/kosong → SEMUA kandidat
     *
     * NOTE: calons table has NO election_id column (schema is global, not per-election).
     * Ballot must show ALL active calons (incl. those with zero votes in this election),
     * so query Calon directly instead of $election->candidates() (resolves via votes pivot).
     *
     * @return array{calons: Collection<int, Calon>, showAll: bool, genderLabel: string|null}
     */
    public function ballotCandidates(bool $isGuru, ?string $gender): array
    {
        $showAll = true;
        $genderLabel = null;

        if ($isGuru) {
            $calons = Calon::active()->ordered()->get();
        } else {
            if ($gender === 'L' || $gender === 'P') {
                $calons = Calon::active()->ordered()->byGender($gender)->get();
                $showAll = false;
                $genderLabel = $gender === 'L' ? 'Laki-laki' : 'Perempuan';
            } else {
                // Fallback aman: tampilkan semua kandidat aktif (jangan blokir voting)
                $calons = Calon::active()->ordered()->get();
            }
        }

        return [
            'calons' => $calons,
            'showAll' => $showAll,
            'genderLabel' => $genderLabel,
        ];
    }
}
