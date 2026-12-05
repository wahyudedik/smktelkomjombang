<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Events>
 */
class EventsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Kolom NOT NULL tanpa default pada tabel `events`:
     * - title
     * - date
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(4),
            'description' => fake()->paragraph(3),
            'date' => fake()->dateTimeBetween('now', '+6 months'),
            'category' => fake()->randomElement(['akademik', 'non-akademik', 'umum', 'prestasi']),
            'image' => null,
            'status' => 'active',
        ];
    }

    /**
     * State: event sudah lewat (past event).
     */
    public function past(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => fake()->dateTimeBetween('-6 months', '-1 day'),
        ]);
    }

    /**
     * State: event non-aktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
