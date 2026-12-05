<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Kolom NOT NULL tanpa default pada tabel `testimonials`:
     * - name
     * - email
     * - testimonial
     *
     * Catatan: tabel TIDAK punya kolom `status`; status moderasi memakai
     * kolom boolean `is_approved`.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name('id_ID'),
            'email' => fake()->unique()->safeEmail(),
            'position' => fake()->randomElement(['Alumni', 'Orang Tua Siswa', 'Siswa', 'Mitra Industri']),
            'class' => fake()->randomElement(['XII TKJ 1', 'XII RPL 1', 'XII AKL 1', null]),
            'graduation_year' => fake()->numberBetween(2015, (int) now()->format('Y')),
            'testimonial' => fake()->paragraph(3),
            'rating' => fake()->numberBetween(3, 5),
            'photo' => null,
            'is_approved' => false,
            'is_featured' => false,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    /**
     * State: testimonial sudah disetujui (tampil di landing page).
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_approved' => true,
        ]);
    }

    /**
     * State: testimonial unggulan (ditampilkan paling atas).
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_approved' => true,
            'is_featured' => true,
        ]);
    }
}
