<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Kelulusan>
 */
class KelulusanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Kolom NOT NULL tanpa default pada tabel `kelulusans`:
     * - nama
     * - nisn (unique)
     * - tahun_ajaran
     * - status (punya default 'lulus', tetap diisi eksplisit agar jelas)
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name('id_ID'),
            'nisn' => fake()->unique()->numerify('00#########'),
            'nis' => fake()->unique()->numerify('00#####'),
            'jurusan' => fake()->randomElement(['TKJ', 'RPL', 'AKL', 'DKV', 'IPA', 'IPS']),
            'tahun_ajaran' => (string) fake()->numberBetween(2020, (int) now()->format('Y')),
            'status' => 'lulus',
            'tempat_kuliah' => null,
            'tempat_kerja' => null,
            'jurusan_kuliah' => null,
            'jabatan_kerja' => null,
            'no_hp' => fake()->numerify('08##########'),
            'no_wa' => fake()->numerify('628##########'),
            'alamat' => fake()->address(),
            'prestasi' => null,
            'catatan' => null,
            'foto' => null,
            'is_active' => true,
            'tanggal_lulus' => now()->subMonths(6),
            'siswa_id' => null,
            'check_count' => 0,
            'last_checked_at' => null,
            'check_ip' => null,
            'check_user_agent' => null,
        ];
    }

    /**
     * State: kelulusan dengan status "tidak_lulus".
     */
    public function tidakLulus(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'tidak_lulus',
        ]);
    }

    /**
     * State: kelulusan non-aktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
