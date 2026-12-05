<?php

namespace App\Services\Osis;

use App\Models\Guru;
use App\Models\Pemilih;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Logika domain pemilih OSIS: query filter, export, daftar kelas,
 * dan sinkronisasi otomatis pemilih dari data siswa & guru.
 */
class OsisPemilihService
{
    /**
     * Query dasar daftar pemilih dengan filter status/kelas/pencarian.
     */
    public function filteredIndexQuery(Request $request): Builder
    {
        $query = Pemilih::query();

        // Filter by status
        if ($request->has('status') && $request->status !== '') {
            if ($request->status === 'sudah_memilih') {
                $query->sudahMemilih();
            } elseif ($request->status === 'belum_memilih') {
                $query->belumMemilih();
            }
        }

        // Filter by class
        if ($request->has('kelas') && $request->kelas !== '') {
            $query->kelas($request->kelas);
        }

        // Search by name or NIS
        if ($request->has('search') && $request->search !== '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', '%' . $search . '%')
                    ->orWhere('nis', 'like', '%' . $search . '%');
            });
        }

        return $query;
    }

    /**
     * Query export pemilih (dengan relasi user) + filter status/user_type/has_voted.
     */
    public function exportQuery(Request $request): Builder
    {
        $query = Pemilih::with('user');

        // Apply filters
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->has('user_type') && $request->user_type !== '') {
            $query->where('user_type', $request->user_type);
        }

        if ($request->has('has_voted') && $request->has_voted !== '') {
            $hasVoted = $request->has_voted === '1' || $request->has_voted === 'yes';
            $query->where('status', $hasVoted ? 'sudah_memilih' : 'belum_memilih');
        }

        return $query;
    }

    /**
     * Daftar kelas yang tersedia untuk dropdown pemilih.
     *
     * @return array<int, string>
     */
    public function availableClasses(): array
    {
        return [
            'X IPA 1',
            'X IPA 2',
            'X IPA 3',
            'X IPS 1',
            'X IPS 2',
            'X IPS 3',
            'XI IPA 1',
            'XI IPA 2',
            'XI IPA 3',
            'XI IPS 1',
            'XI IPS 2',
            'XI IPS 3',
            'XII IPA 1',
            'XII IPA 2',
            'XII IPA 3',
            'XII IPS 1',
            'XII IPS 2',
            'XII IPS 3',
        ];
    }

    /**
     * Buat/update record pemilih otomatis dari data siswa & guru.
     *
     * Urutan: semua siswa dulu (create/update), lalu semua guru — identik
     * dengan implementasi lama.
     *
     * @return array{created: int, updated: int}
     */
    public function syncFromUsers(): array
    {
        $createdCount = 0;
        $updatedCount = 0;

        // Import from Siswa
        $siswas = Siswa::with('user')->get();
        foreach ($siswas as $siswa) {
            if ($siswa->user) {
                $existingPemilih = Pemilih::where('user_id', $siswa->user->id)->first();

                if (!$existingPemilih) {
                    Pemilih::create([
                        'user_id' => $siswa->user->id,
                        'user_type' => 'siswa', // Keep user_type in pemilihs table for tracking
                        'nama' => $siswa->nama_lengkap,
                        'nis' => $siswa->nis,
                        'nisn' => $siswa->nisn,
                        'kelas' => $siswa->kelas,
                        'jenis_kelamin' => $siswa->jenis_kelamin,
                        'email' => $siswa->email,
                        'nomor_hp' => $siswa->no_telepon,
                        'alamat' => $siswa->alamat,
                        'status' => 'belum_memilih',
                        'is_active' => true,
                    ]);
                    $createdCount++;
                } else {
                    // Update existing pemilih data
                    $existingPemilih->update([
                        'nama' => $siswa->nama_lengkap,
                        'nis' => $siswa->nis,
                        'nisn' => $siswa->nisn,
                        'kelas' => $siswa->kelas,
                        'jenis_kelamin' => $siswa->jenis_kelamin,
                        'email' => $siswa->email,
                        'nomor_hp' => $siswa->no_telepon,
                        'alamat' => $siswa->alamat,
                    ]);
                    $updatedCount++;
                }
            }
        }

        // Import from Guru
        $gurus = Guru::with('user')->get();
        foreach ($gurus as $guru) {
            if ($guru->user) {
                $existingPemilih = Pemilih::where('user_id', $guru->user->id)->first();

                if (!$existingPemilih) {
                    Pemilih::create([
                        'user_id' => $guru->user->id,
                        'user_type' => 'guru', // Keep user_type in pemilihs table for tracking
                        'nama' => $guru->nama_lengkap,
                        'nis' => $guru->nip, // Guru menggunakan NIP sebagai identifier
                        'nisn' => null,
                        'kelas' => 'Guru', // Guru tidak punya kelas, set default
                        'jenis_kelamin' => $guru->jenis_kelamin,
                        'email' => $guru->email,
                        'nomor_hp' => $guru->no_telepon,
                        'alamat' => $guru->alamat,
                        'status' => 'belum_memilih',
                        'is_active' => true,
                    ]);
                    $createdCount++;
                } else {
                    // Update existing pemilih data
                    $existingPemilih->update([
                        'nama' => $guru->nama_lengkap,
                        'nis' => $guru->nip,
                        'kelas' => 'Guru',
                        'jenis_kelamin' => $guru->jenis_kelamin,
                        'email' => $guru->email,
                        'nomor_hp' => $guru->no_telepon,
                        'alamat' => $guru->alamat,
                    ]);
                    $updatedCount++;
                }
            }
        }

        return [
            'created' => $createdCount,
            'updated' => $updatedCount,
        ];
    }
}
