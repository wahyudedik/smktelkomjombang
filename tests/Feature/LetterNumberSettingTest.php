<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterCounter;
use App\Models\LetterCounterReset;
use App\Models\LetterFormat;
use App\Models\LetterFormatSegment;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test fitur Setting & Reset Nomor Surat (Fase 3).
 *
 * Prinsip yang diuji: reset hanya menggeser counter. Tabel `letters` tidak pernah
 * diubah/dihapus. Preview bersifat read-only (tidak menaikkan counter).
 */
class LetterNumberSettingTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;
    protected LetterFormat $format;

    protected function setUp(): void
    {
        parent::setUp();

        // PermissionSeeder membuat permission surat.* dan role superadmin (bypass).
        $this->seed(PermissionSeeder::class);

        $this->superadmin = User::factory()->create();
        $this->superadmin->assignRole('superadmin');

        $this->format = LetterFormat::create([
            'name' => 'Surat Undangan',
            'description' => 'Format surat undangan',
            'type' => 'out',
            'period_mode' => 'year',
            'counter_scope' => 'global',
            'is_active' => true,
        ]);

        // Segmen: {seq:3} /UND/ {year}
        LetterFormatSegment::create([
            'letter_format_id' => $this->format->id,
            'type' => 'sequence',
            'padding' => 3,
            'order' => 0,
        ]);
        LetterFormatSegment::create([
            'letter_format_id' => $this->format->id,
            'type' => 'text',
            'value' => '/UND/',
            'order' => 1,
        ]);
        LetterFormatSegment::create([
            'letter_format_id' => $this->format->id,
            'type' => 'year',
            'order' => 2,
        ]);
    }

    /**
     * Helper membuat surat keluar terbit.
     */
    protected function makeOutgoingLetter(string $number, int $sequence, string $date = '2026-01-15'): Letter
    {
        return Letter::create([
            'type' => 'outgoing',
            'letter_format_id' => $this->format->id,
            'letter_number' => $number,
            'sequence_number' => $sequence,
            'letter_date' => $date,
            'recipient' => 'Orang Tua Siswa',
            'subject' => 'Undangan Rapat',
            'status' => 'sent',
            'created_by' => $this->superadmin->id,
        ]);
    }

    /**
     * Helper membuat / menaikkan counter.
     */
    protected function makeCounter(int $year, ?int $month, int $value, ?string $unit = null): LetterCounter
    {
        return LetterCounter::create([
            'letter_format_id' => $this->format->id,
            'scope_unit_code' => $unit,
            'year' => $year,
            'month' => $month,
            'current_value' => $value,
        ]);
    }

    public function test_settings_page_renders_for_superadmin(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get(route('admin.letters.settings.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.letters.settings.index');
        $response->assertSee('Setting Nomor Surat');
    }

    public function test_settings_page_forbidden_without_permission(): void
    {
        $plainUser = User::factory()->create();

        $this->actingAs($plainUser)
            ->get(route('admin.letters.settings.index'))
            ->assertStatus(403);

        $this->actingAs($plainUser)
            ->get(route('admin.letters.settings.reset-form'))
            ->assertStatus(403);

        $this->actingAs($plainUser)
            ->post(route('admin.letters.settings.reset'), [
                'mode' => 'manual',
                'reason' => 'Percobaan',
                'confirmation' => 'RESET',
            ])
            ->assertStatus(403);
    }

    public function test_preview_shows_next_number_without_incrementing_counter(): void
    {
        $counter = $this->makeCounter(2026, null, 4);

        $this->actingAs($this->superadmin)
            ->get(route('admin.letters.settings.index'))
            ->assertStatus(200)
            // Counter 4 → nomor berikutnya 005/UND/2026
            ->assertSee('005/UND/2026');

        // Panggil kedua kali.
        $this->actingAs($this->superadmin)
            ->get(route('admin.letters.settings.index'))
            ->assertStatus(200);

        // Nilai counter di DB TIDAK boleh berubah.
        $this->assertSame(4, $counter->fresh()->current_value);
    }

    public function test_reset_by_year_sets_counter_to_zero_and_logs_audit(): void
    {
        $counter = $this->makeCounter(2026, null, 7);

        $response = $this->actingAs($this->superadmin)
            ->post(route('admin.letters.settings.reset'), [
                'mode' => 'year',
                'year' => 2026,
                'reason' => 'Tahun ajaran baru',
                'confirmation' => 'RESET',
            ]);

        $response->assertRedirect(route('admin.letters.settings.index'));
        $response->assertSessionHas('success');

        $this->assertSame(0, $counter->fresh()->current_value);

        $this->assertDatabaseHas('letter_counter_resets', [
            'letter_format_id' => $this->format->id,
            'year' => 2026,
            'mode' => 'year',
            'previous_value' => 7,
            'new_value' => 0,
            'user_id' => $this->superadmin->id,
            'reason' => 'Tahun ajaran baru',
        ]);

        $this->assertSame(1, LetterCounterReset::where('mode', 'year')->count());
    }

    public function test_reset_by_month_only_affects_selected_month(): void
    {
        $july = $this->makeCounter(2026, 7, 4);
        $august = $this->makeCounter(2026, 8, 6);

        $response = $this->actingAs($this->superadmin)
            ->post(route('admin.letters.settings.reset'), [
                'mode' => 'month',
                'year' => 2026,
                'month' => 7,
                'reason' => 'Reset Juli',
                'confirmation' => 'RESET',
            ]);

        $response->assertRedirect(route('admin.letters.settings.index'));
        $response->assertSessionHas('success');

        // Hanya bulan 7 yang direset.
        $this->assertSame(0, $july->fresh()->current_value);
        $this->assertSame(6, $august->fresh()->current_value);

        $this->assertDatabaseHas('letter_counter_resets', [
            'year' => 2026,
            'month' => 7,
            'mode' => 'month',
            'previous_value' => 4,
        ]);
        $this->assertDatabaseMissing('letter_counter_resets', [
            'year' => 2026,
            'month' => 8,
        ]);
    }

    /**
     * R10: mode `all` harus mereset SEMUA counter lintas tahun, berbeda dari mode `year`
     * yang hanya menyentuh satu tahun.
     */
    public function test_reset_mode_all_resets_counters_across_years(): void
    {
        $counter2025 = $this->makeCounter(2025, null, 9);
        $counter2026 = $this->makeCounter(2026, null, 12);
        $counterMonth = $this->makeCounter(2026, 3, 5);

        $this->actingAs($this->superadmin)
            ->post(route('admin.letters.settings.reset'), [
                'mode' => 'all',
                'reason' => 'Migrasi sistem baru',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('admin.letters.settings.index'))
            ->assertSessionHas('success');

        // Ketiga counter (2 tahun berbeda + 1 bulan) semuanya menjadi 0.
        $this->assertSame(0, $counter2025->fresh()->current_value);
        $this->assertSame(0, $counter2026->fresh()->current_value);
        $this->assertSame(0, $counterMonth->fresh()->current_value);

        // Satu baris audit per counter yang direset.
        $this->assertSame(3, LetterCounterReset::where('mode', 'all')->count());

        // Audit menyimpan tahun asal masing-masing counter.
        $this->assertDatabaseHas('letter_counter_resets', [
            'year' => 2025,
            'month' => null,
            'mode' => 'all',
            'previous_value' => 9,
            'new_value' => 0,
        ]);
        $this->assertDatabaseHas('letter_counter_resets', [
            'year' => 2026,
            'month' => 3,
            'mode' => 'all',
            'previous_value' => 5,
            'new_value' => 0,
        ]);
    }

    /**
     * R10 (pembanding): mode `year` hanya menyentuh satu tahun — membuktikan `all` ≠ `year`.
     */
    public function test_reset_mode_year_does_not_touch_other_years(): void
    {
        $y2025 = $this->makeCounter(2025, null, 9);
        $y2026 = $this->makeCounter(2026, null, 12);

        $this->actingAs($this->superadmin)
            ->post(route('admin.letters.settings.reset'), [
                'mode' => 'year',
                'year' => 2026,
                'reason' => 'Reset tahun 2026 saja',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('admin.letters.settings.index'));

        $this->assertSame(9, $y2025->fresh()->current_value);
        $this->assertSame(0, $y2026->fresh()->current_value);
    }

    public function test_reset_requires_confirmation_text(): void
    {
        $counter = $this->makeCounter(2026, null, 5);

        $response = $this->actingAs($this->superadmin)
            ->from(route('admin.letters.settings.reset-form'))
            ->post(route('admin.letters.settings.reset'), [
                'mode' => 'year',
                'year' => 2026,
                'reason' => 'Tanpa konfirmasi',
                'confirmation' => 'reset',
            ]);

        $response->assertSessionHasErrors(['confirmation']);
        $this->assertSame(5, $counter->fresh()->current_value);
        $this->assertSame(0, LetterCounterReset::count());
    }

    public function test_reset_does_not_change_existing_issued_letter_numbers(): void
    {
        $counter = $this->makeCounter(2026, null, 3);
        $letter = $this->makeOutgoingLetter('003/UND/2026', 3);

        $this->actingAs($this->superadmin)
            ->post(route('admin.letters.settings.reset'), [
                'mode' => 'year',
                'year' => 2026,
                'reason' => 'Reset setelah surat terbit',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('admin.letters.settings.index'));

        // Counter bergeser ke 0...
        $this->assertSame(0, $counter->fresh()->current_value);

        // ...tetapi nomor surat yang sudah terbit TETAP utuh dan tidak terhapus.
        $this->assertDatabaseHas('letters', [
            'id' => $letter->id,
            'letter_number' => '003/UND/2026',
            'sequence_number' => 3,
        ]);

        $letter->refresh();
        $this->assertSame('003/UND/2026', $letter->letter_number);
    }
}
